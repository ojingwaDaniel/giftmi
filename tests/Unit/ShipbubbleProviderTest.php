<?php

namespace Tests\Unit;

use App\Jobs\BookLogisticsShipment;
use App\Services\ShipbubbleProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShipbubbleProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['logistics.shipbubble.api_key' => 'sb_sandbox_test-key', 'logistics.shipbubble.base_url' => 'https://api.shipbubble.com/v1']);
    }

    public function test_it_validates_addresses_against_the_documented_api_with_bearer_auth(): void
    {
        Http::fake(['api.shipbubble.com/v1/shipping/address/validate' => Http::response(['status' => 'success', 'data' => ['address_code' => 'addr_test']], 200)]);
        $result = app(ShipbubbleProvider::class)->validateAddress(['name' => 'Recipient', 'email' => 'recipient@example.test', 'phone' => '+2348000000000', 'address' => 'Abuja']);
        $this->assertSame('addr_test', $result['address_code']);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.shipbubble.com/v1/shipping/address/validate'
            && $request->hasHeader('Authorization', 'Bearer sb_sandbox_test-key')
            && $request['address'] === 'Abuja');
    }

    public function test_it_requests_rates_and_creates_a_label_using_the_returned_quote_identifiers(): void
    {
        Http::fake([
            'api.shipbubble.com/v1/shipping/fetch_rates' => Http::response(['data' => ['request_token' => 'token-123', 'couriers' => []]], 200),
            'api.shipbubble.com/v1/shipping/labels' => Http::response(['data' => ['order_id' => 'ship-123']], 200),
        ]);
        $provider = app(ShipbubbleProvider::class);
        $rates = $provider->rates(['sender_address_code' => 'send', 'reciever_address_code' => 'receive', 'pickup_date' => '2026-12-10', 'category_id' => 1, 'package_items' => []]);
        $provider->createShipment(['request_token' => $rates['request_token'], 'service_code' => 'express', 'courier_id' => 'courier-1']);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/shipping/fetch_rates') && $request['reciever_address_code'] === 'receive');
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/shipping/labels') && $request['request_token'] === 'token-123' && $request['courier_id'] === 'courier-1');
    }

    public function test_provider_status_mapping_never_guesses_unknown_states(): void
    {
        $this->assertSame('courier_delivered', BookLogisticsShipment::mapStatus('completed'));
        $this->assertSame('in_transit', BookLogisticsShipment::mapStatus('in_transit'));
        $this->assertNull(BookLogisticsShipment::mapStatus('some_future_provider_status'));
        $this->assertGreaterThan(BookLogisticsShipment::statusRank('picked_up'), BookLogisticsShipment::statusRank('in_transit'));
    }

    public function test_it_follows_documented_pagination_and_normalizes_tracking_details(): void
    {
        Http::fake([
            'api.shipbubble.com/v1/shipping/labels*' => Http::response(['data' => [
                'results' => [['order_id' => 'SB-123', 'status' => 'picked_up', 'courier' => ['tracking_code' => 'TRK-123'], 'tracking_url' => 'https://track.example.test/SB-123']],
                'pagination' => ['current' => 1, 'next' => 1],
            ]], 200),
        ]);

        $shipment = app(ShipbubbleProvider::class)->track('SB-123');

        $this->assertSame('TRK-123', $shipment['tracking_number']);
        $this->assertSame('https://track.example.test/SB-123', $shipment['tracking_url']);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/shipping/labels?Page=1&PerPage=100'));
    }
}
