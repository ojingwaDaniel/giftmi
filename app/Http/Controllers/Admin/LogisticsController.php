<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\LogisticsProvider;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessLogisticsWebhook;
use App\Models\LogisticsFinancialTransaction;
use App\Models\LogisticsShipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class LogisticsController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('manage_marketplace'), 403);
        $shipments = LogisticsShipment::query()->with(['sellerOrder.order.user', 'sellerOrder.sellerProfile', 'sellerOrder.items', 'quote', 'histories'])
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest()->paginate(25)->withQueryString();
        $transactions = LogisticsFinancialTransaction::query()->latest()->limit(100)->get();
        return view('admin.logistics.index', ['shipments' => $shipments, 'transactions' => $transactions, 'filters' => $request->only('status'), 'enabled' => config('logistics.enabled'), 'methods' => config('logistics.enabled_methods', [])]);
    }

    public function reconcile(Request $request, LogisticsShipment $shipment): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('manage_marketplace'), 403);
        abort_unless($shipment->provider_shipment_id, 409, 'No provider shipment exists to reconcile.');
        $event = \App\Models\LogisticsWebhookEvent::create(['provider' => $shipment->provider, 'event_hash' => hash('sha256', 'manual:'.$shipment->id.':'.now()->timestamp), 'provider_shipment_id' => $shipment->provider_shipment_id, 'processing_status' => 'queued', 'safe_payload' => ['source' => 'admin_reconcile']]);
        ProcessLogisticsWebhook::dispatch($event->id);
        return back()->with('status', 'Shipment reconciliation queued.');
    }

    public function cancel(Request $request, LogisticsShipment $shipment, LogisticsProvider $provider): RedirectResponse
    {
        abort_unless($request->user()?->hasPermission('manage_marketplace'), 403);
        abort_unless($shipment->provider_shipment_id && in_array($shipment->status, ['shipment_booked', 'pickup_scheduled'], true), 409, 'Only a scheduled shipment can be cancelled.');
        try {
            $provider->cancel($shipment->provider_shipment_id);
            DB::transaction(function () use ($shipment): void {
                $locked = LogisticsShipment::query()->lockForUpdate()->findOrFail($shipment->id);
                $before = $locked->status;
                $locked->update(['status' => 'cancelled']);
                $locked->histories()->create(['from_status' => $before, 'to_status' => 'cancelled', 'source' => 'admin', 'occurred_at' => now()]);
            });
            return back()->with('status', 'Shipbubble accepted the cancellation request.');
        } catch (Throwable $exception) { report($exception); return back()->withErrors(['logistics' => 'Shipbubble could not confirm cancellation. Reconcile before retrying.']); }
    }
}
