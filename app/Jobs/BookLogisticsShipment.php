<?php

namespace App\Jobs;

use App\Contracts\LogisticsProvider;
use App\Models\LogisticsFinancialTransaction;
use App\Models\LogisticsShipment;
use App\Models\LogisticsShipmentStatusHistory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class BookLogisticsShipment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 45;

    public function __construct(public readonly int $shipmentId) {}

    public function handle(LogisticsProvider $provider): void
    {
        $shipment = LogisticsShipment::query()->with(['sellerOrder.order', 'quote'])->findOrFail($this->shipmentId);
        if ($shipment->provider_shipment_id || $shipment->status !== 'booking_pending') return;
        if ($shipment->sellerOrder->order->payment_status !== 'paid' || ! $shipment->sellerOrder->seller_ready_at) return;
        if (! $shipment->quote || $shipment->quote->expires_at->isPast()) {
            $shipment->update(['status' => 'booking_failed', 'failure_reason' => 'The selected shipping quote has expired. Refresh the rate and obtain approval before booking.']);
            return;
        }

        $locked = DB::transaction(function () use ($shipment): bool {
            $current = LogisticsShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            if ($current->provider_shipment_id || $current->status !== 'booking_pending') return false;
            $current->update(['status' => 'booking_in_progress', 'booking_started_at' => now()]);
            $current->histories()->create(['from_status' => 'booking_pending', 'to_status' => 'booking_in_progress', 'source' => 'booking', 'occurred_at' => now()]);
            return true;
        });
        if (! $locked) return;

        try {
            $response = $provider->createShipment([
                'request_token' => $shipment->quote->request_token,
                'service_code' => $shipment->quote->service_code,
                'courier_id' => $shipment->quote->courier_id,
            ]);
            $providerId = (string) ($response['order_id'] ?? $response['shipment_id'] ?? '');
            if ($providerId === '') throw new \RuntimeException('Shipbubble booking returned no shipment identifier; reconcile before retrying.');
            $oldStatus = $shipment->status;
            $courier = is_array($response['courier'] ?? null) ? $response['courier'] : [];
            $payment = is_array($response['payment'] ?? null) ? $response['payment'] : [];
            $actualShippingCost = (float) ($payment['shipping_fee'] ?? $shipment->quote->provider_wallet_amount ?? $shipment->quote->amount);
            $shipment->update([
                'provider_shipment_id' => $providerId,
                'status' => $this->mapStatus((string) ($response['status'] ?? 'confirmed')) ?? 'shipment_booked',
                'courier_name' => $courier['name'] ?? $shipment->quote->courier_name,
                'tracking_number' => $courier['tracking_code'] ?? $response['tracking_number'] ?? null,
                'tracking_url' => $response['tracking_url'] ?? null,
                'shipping_label_url' => $response['waybill_document'] ?? $response['label_url'] ?? null,
                'shipping_cost' => $actualShippingCost,
                'provider_data' => ['service_type' => $shipment->quote->service_type],
                'booked_at' => now(), 'failure_reason' => null,
            ]);
            LogisticsShipmentStatusHistory::create(['logistics_shipment_id' => $shipment->id, 'from_status' => $oldStatus, 'to_status' => $shipment->fresh()->status, 'source' => 'booking', 'occurred_at' => now()]);
            LogisticsFinancialTransaction::firstOrCreate(['reference' => 'courier-expense-'.$providerId], [
                'order_id' => $shipment->sellerOrder->order_id, 'seller_order_id' => $shipment->seller_order_id,
                'logistics_shipment_id' => $shipment->id, 'transaction_type' => 'logistics_expense',
                'amount' => $actualShippingCost, 'currency' => $shipment->quote->currency,
            ]);
        } catch (Throwable $exception) {
            // A timeout can happen after the provider accepted the request. Never blindly retry: reconcile first.
            if (! $shipment->fresh()->provider_shipment_id) {
                $shipment->update(['status' => 'booking_in_progress', 'failure_reason' => 'Booking outcome needs reconciliation before another attempt.']);
            }
            report($exception);
        }
    }

    public static function mapStatus(string $status): ?string
    {
        return match (strtolower($status)) {
            'pending', 'confirmed' => 'shipment_booked', 'picked_up' => 'picked_up', 'in_transit' => 'in_transit',
            'out_for_delivery' => 'out_for_delivery', 'completed', 'delivered' => 'courier_delivered',
            'cancelled' => 'cancelled', 'failed', 'delivery_failed' => 'delivery_failed', 'returned' => 'returned',
            default => null,
        };
    }

    public static function statusRank(string $status): int
    {
        return array_search($status, ['awaiting_seller_preparation','booking_pending','shipment_booked','pickup_scheduled','picked_up','in_transit','out_for_delivery','courier_delivered'], true) ?: 0;
    }
}
