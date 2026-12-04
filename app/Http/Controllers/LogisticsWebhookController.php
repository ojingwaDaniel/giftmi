<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessLogisticsWebhook;
use App\Models\LogisticsWebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Throwable;

class LogisticsWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(config('logistics.enabled'), 404);
        $body = $request->json()->all();
        $providerId = (string) ($body['order_id'] ?? '');
        abort_if($providerId === '', 422, 'Missing shipment identifier.');
        $eventHash = hash('sha256', $request->getContent());
        $event = LogisticsWebhookEvent::firstOrCreate(['event_hash' => $eventHash], [
            'provider' => 'shipbubble', 'provider_shipment_id' => $providerId,
            'status' => isset($body['status']) ? Str::limit((string) $body['status'], 40, '') : null,
            'safe_payload' => ['status' => $body['status'] ?? null],
        ]);
        if ($event->wasRecentlyCreated) ProcessLogisticsWebhook::dispatch($event->id);
        return response()->json(['received' => true]);
    }
}
