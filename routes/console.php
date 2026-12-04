<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\LogisticsShipment;
use App\Models\LogisticsWebhookEvent;
use App\Jobs\ProcessLogisticsWebhook;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('logistics:reconcile', function (): void {
    if (! config('logistics.enabled')) { $this->warn('Logistics feature flag is disabled.'); return; }
    LogisticsShipment::query()->where('provider', 'shipbubble')->whereNotNull('provider_shipment_id')
        ->whereNotIn('status', ['courier_delivered', 'cancelled', 'returned'])
        ->where(fn ($query) => $query->whereNull('last_provider_event_at')->orWhere('last_provider_event_at', '<', now()->subMinutes(15)))
        ->limit(200)->get()->each(function (LogisticsShipment $shipment): void {
            $event = LogisticsWebhookEvent::create([
                'provider' => 'shipbubble',
                'event_hash' => hash('sha256', 'scheduled-reconcile:'.$shipment->id.':'.now()->format('YmdHi')),
                'provider_shipment_id' => $shipment->provider_shipment_id,
                'processing_status' => 'queued', 'safe_payload' => ['source' => 'scheduled_reconciliation'],
            ]);
            ProcessLogisticsWebhook::dispatch($event->id);
        });
    $this->info('Shipment reconciliation jobs queued.');
})->purpose('Reconcile Shipbubble shipment states');

Schedule::command('logistics:reconcile')->everyFifteenMinutes()->withoutOverlapping();
