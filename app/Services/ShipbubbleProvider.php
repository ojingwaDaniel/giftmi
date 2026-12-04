<?php

namespace App\Services;

use App\Contracts\LogisticsProvider;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class ShipbubbleProvider implements LogisticsProvider
{
    private function request(): PendingRequest
    {
        $key = config('logistics.shipbubble.api_key');
        if (! is_string($key) || $key === '') {
            throw new RuntimeException('Shipbubble is not configured. Set SHIPBUBBLE_API_KEY in the application environment.');
        }

        return Http::baseUrl(rtrim((string) config('logistics.shipbubble.base_url'), '/'))
            ->withToken($key)
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('logistics.shipbubble.connect_timeout', 5))
            ->timeout((int) config('logistics.shipbubble.timeout', 15));
    }

    public function validateAddress(array $address): array
    {
        return $this->request()->post('/shipping/address/validate', $address)->throw()->json('data') ?? [];
    }

    public function rates(array $shipment): array
    {
        return $this->request()->post('/shipping/fetch_rates', $shipment)->throw()->json('data') ?? [];
    }

    public function createShipment(array $quote): array
    {
        return $this->request()->post('/shipping/labels', [
            'request_token' => $quote['request_token'],
            'service_code' => $quote['service_code'],
            'courier_id' => $quote['courier_id'],
        ])->throw()->json('data') ?? [];
    }

    public function track(string $providerShipmentId): ?array
    {
        return $this->findShipment($providerShipmentId);
    }

    public function cancel(string $providerShipmentId): bool
    {
        $response = $this->request()->post('/shipping/labels/cancel/'.rawurlencode($providerShipmentId));
        if (! $response->successful() || $response->json('status') !== 'success') {
            throw new RuntimeException('Shipbubble could not cancel this shipment. Only scheduled shipments may be cancelled.');
        }

        return true;
    }

    public function processWebhook(array $event): ?array
    {
        $shipmentId = (string) ($event['order_id'] ?? '');
        if ($shipmentId === '') {
            return null;
        }

        // Shipbubble's published webhook reference shows no signature contract. Treat the body only as a hint and
        // verify current shipment state against the authenticated Shipbubble API before changing Giftmi records.
        return $this->findShipment($shipmentId);
    }

    public function reconcile(string $providerShipmentId): ?array
    {
        return $this->findShipment($providerShipmentId);
    }

    /** @return array<int, array{id: int, name: string}> */
    public function packageCategories(): array
    {
        $categories = $this->request()->get('/shipping/labels/categories')->throw()->json('data') ?? [];

        return collect($categories)->map(fn (array $category): array => [
            'id' => (int) ($category['category_id'] ?? 0),
            'name' => (string) ($category['category'] ?? ''),
        ])->filter(fn (array $category): bool => $category['id'] > 0 && $category['name'] !== '')->values()->all();
    }

    /** @return array<string, mixed>|null */
    private function findShipment(string $providerShipmentId): ?array
    {
        try {
            $data = [];
            $page = 1;
            $lastPage = 1;
            do {
                $response = $this->request()->get('/shipping/labels', ['Page' => $page, 'PerPage' => 100])->throw();
                $pageData = $response->json('data.results') ?? [];
                $data = array_merge($data, $pageData);
                $lastPage = max(1, (int) ($response->json('data.pagination.next') ?? $page));
                $page++;
            } while ($page <= $lastPage && $page <= 100);
        } catch (Throwable $exception) {
            report($exception);
            throw new RuntimeException('Shipbubble could not confirm the shipment status. Please reconcile before retrying.', previous: $exception);
        }

        foreach ($data as $shipment) {
            if (! is_array($shipment) || ! hash_equals((string) ($shipment['order_id'] ?? ''), $providerShipmentId)) continue;
            $courier = is_array($shipment['courier'] ?? null) ? $shipment['courier'] : [];
            return array_merge($shipment, [
                'tracking_number' => $courier['tracking_code'] ?? null,
                'tracking_url' => $shipment['tracking_url'] ?? null,
            ]);
        }

        return null;
    }
}
