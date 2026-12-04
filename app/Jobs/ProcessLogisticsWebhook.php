<?php

namespace App\Jobs;

use App\Contracts\LogisticsProvider;
use App\Models\LogisticsShipment;
use App\Models\LogisticsShipmentStatusHistory;
use App\Models\LogisticsWebhookEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProcessLogisticsWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 4;
    public function __construct(public readonly int $eventId) {}

    public function handle(LogisticsProvider $provider): void
    {
        $event = LogisticsWebhookEvent::findOrFail($this->eventId);
        if ($event->processing_status === 'processed') return;
        try {
            $current = $provider->processWebhook(['order_id' => $event->provider_shipment_id]);
            $shipment = LogisticsShipment::where('provider', $event->provider)->where('provider_shipment_id', $event->provider_shipment_id)->first();
            if ($shipment && $current) {
                $next = BookLogisticsShipment::mapStatus((string) ($current['status'] ?? ''));
                if (! $next) { $event->update(['processing_status' => 'processed', 'processed_at' => now()]); return; }
                DB::transaction(function () use ($shipment, $next, $event, $current): void {
                    $locked = LogisticsShipment::query()->lockForUpdate()->findOrFail($shipment->id);
                    $from = $locked->status;
                    $occurred = now();
                    $safeCancellation = $next === 'cancelled' && ! in_array($from, ['courier_delivered', 'returned'], true);
                    if ($next !== $from && ($safeCancellation || ($from !== 'courier_delivered' && BookLogisticsShipment::statusRank($next) >= BookLogisticsShipment::statusRank($from)))) {
                        $locked->update(['status' => $next, 'courier_delivered_at' => $next === 'courier_delivered' ? $occurred : $locked->courier_delivered_at, 'last_provider_event_at' => $occurred, 'tracking_number' => $current['tracking_number'] ?? $locked->tracking_number, 'tracking_url' => $current['tracking_url'] ?? $locked->tracking_url]);
                        LogisticsShipmentStatusHistory::create(['logistics_shipment_id' => $locked->id, 'from_status' => $from, 'to_status' => $next, 'source' => 'shipbubble_verified', 'provider_event_id' => $event->event_hash, 'occurred_at' => $occurred]);
                    }
                    $event->update(['processing_status' => 'processed', 'processed_at' => now()]);
                });
            } else $event->update(['processing_status' => 'processed', 'processed_at' => now()]);
        } catch (Throwable $exception) {
            $event->update(['processing_status' => 'failed', 'failure_reason' => 'Provider status verification failed.']);
            report($exception);
            throw $exception;
        }
    }
}
