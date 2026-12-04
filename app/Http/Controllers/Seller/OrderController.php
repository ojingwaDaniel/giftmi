<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Mail\CustomerOrderStatusUpdated;
use App\Jobs\BookLogisticsShipment;
use App\Models\LogisticsShipment;
use App\Models\SellerOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $sellerProfile = $request->user()->sellerProfile()->firstOrFail();
        $sellerProfile->sellerOrders()->whereNull('seller_viewed_at')->whereHas('order', fn ($query) => $query->where('payment_status', 'paid'))->update(['seller_viewed_at' => now()]);
        $orders = $sellerProfile->sellerOrders()
            ->with(['order.user', 'items', 'logisticsShipment.quote'])
            ->whereHas('order', fn ($query) => $query->where('payment_status', 'paid'))
            ->latest()
            ->paginate(20);

        return view('seller.orders.index', [
            'orders' => $orders,
            'sellerProfile' => $sellerProfile,
            'dashboardUrl' => route('seller.dashboard'),
            'listingUrl' => route('seller.listings.index'),
            'ordersUrl' => route('seller.orders.index'),
            'payoutUrl' => route('seller.payouts.index'),
            'homeUrl' => route('home'),
            'logoutUrl' => route('logout'),
        ]);
    }

    public function updateStatus(Request $request, SellerOrder $sellerOrder): RedirectResponse
    {
        $sellerProfile = $request->user()->sellerProfile()->firstOrFail();
        $sellerOrder = $sellerProfile->sellerOrders()->with(['order.user', 'sellerProfile'])->findOrFail($sellerOrder->id);
        $validated = $request->validate(['status' => ['required', 'in:processing,dispatched,delivered']]);
        $allowedNextStatuses = match ($sellerOrder->status) {
            'processing' => ['dispatched', 'delivered'],
            'dispatched' => ['delivered'],
            default => [],
        };
        abort_unless(in_array($validated['status'], $allowedNextStatuses, true), 409, 'This delivery status cannot be changed further.');
        if ($validated['status'] === 'delivered' && $sellerOrder->delivery_method === 'shipbubble') {
            abort_unless($sellerOrder->logisticsShipment?->courier_delivered_at, 409, 'Shipbubble must first confirm courier delivery.');
        }

        DB::transaction(function () use ($sellerOrder, $validated): void {
            $lockedSellerOrder = SellerOrder::query()->lockForUpdate()->findOrFail($sellerOrder->id);
            abort_unless($lockedSellerOrder->status === 'processing' || $lockedSellerOrder->status === 'dispatched', 409);
            $lockedSellerOrder->update([
                'status' => $validated['status'],
                'delivered_at' => $validated['status'] === 'delivered' ? now() : null,
            ]);
        });

        try {
            Mail::to($sellerOrder->order->user->email)->send(new CustomerOrderStatusUpdated($sellerOrder->fresh(['order', 'sellerProfile'])));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return back()->with('status', 'The customer has been sent a delivery update.');
    }

    public function readyForPickup(Request $request, SellerOrder $sellerOrder): RedirectResponse
    {
        $profile = $request->user()->sellerProfile()->firstOrFail();
        $sellerOrder = $profile->sellerOrders()->with('order')->findOrFail($sellerOrder->id);
        abort_unless($sellerOrder->order->payment_status === 'paid' && $sellerOrder->delivery_method === 'shipbubble', 409);
        $shipment = $sellerOrder->logisticsShipment()->firstOrFail();
        abort_unless(in_array($shipment->status, ['awaiting_seller_preparation', 'booking_failed'], true), 409, 'This shipment is not ready for pickup confirmation.');
        abort_unless($shipment->quote && ! $shipment->quote->expires_at->isPast(), 409, 'The shipping quote expired. Refresh it and get customer approval before booking.');
        DB::transaction(function () use ($sellerOrder, $shipment): void {
            $locked = LogisticsShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            abort_unless(! $locked->provider_shipment_id && in_array($locked->status, ['awaiting_seller_preparation', 'booking_failed'], true), 409);
            $locked->update(['status' => 'booking_pending', 'failure_reason' => null]);
            $sellerOrder->update(['seller_ready_at' => now()]);
        });
        BookLogisticsShipment::dispatch($shipment->id)->afterCommit();
        return back()->with('status', 'Package marked ready. Giftmi is booking the selected courier; the order will not be marked dispatched until booking is confirmed.');
    }
}
