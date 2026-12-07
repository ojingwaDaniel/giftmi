<?php

namespace App\Http\Controllers\Customer;

use App\Contracts\LogisticsProvider;
use App\Http\Controllers\Controller;
use App\MarketplaceListingType;
use App\Models\CustomerCartItem;
use App\Models\LogisticsQuote;
use App\Models\LogisticsValidatedAddress;
use App\Models\MarketplacePricingSetting;
use App\Models\User;
use App\SellerApplicationStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class LogisticsQuoteController extends Controller
{
    public function __invoke(Request $request, LogisticsProvider $provider): JsonResponse
    {
        $settings = MarketplacePricingSetting::query()->pluck('value', 'key');
        $enabledMethods = array_map('trim', explode(',', (string) ($settings['logistics_enabled_methods'] ?? implode(',', config('logistics.enabled_methods', [])))));
        abort_unless(config('logistics.enabled') && in_array('shipbubble', $enabledMethods, true) && in_array('shipbubble', config('logistics.enabled_methods', []), true), 404);
        /** @var User $customer */
        $customer = $request->user();
        abort_unless($customer->canShop(), 403);
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:150'], 'recipient_phone' => ['required', 'string', 'max:32'],
            'recipient_email' => ['nullable', 'email', 'max:255'], 'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'], 'state' => ['required', Rule::in(config('marketplace.states'))],
            'postal_code' => ['nullable', 'string', 'max:20'], 'requested_delivery_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(90)->toDateString()],
        ]);
        $items = ($customer->customerCart?->items()->with(['listing.sellerProfile'])->get() ?? collect())
            ->filter(fn (CustomerCartItem $item): bool => $item->listing && $item->listing->type === MarketplaceListingType::Product
                && $item->listing->status->value === 'published'
                && $item->listing->sellerProfile?->status === SellerApplicationStatus::Approved
                && (int) $item->listing->seller_profile_id !== (int) ($customer->sellerProfile?->id ?? 0));
        if ($items->isEmpty()) return response()->json(['groups' => []]);
        if (Carbon::parse($data['requested_delivery_date'])->gt(now()->addDays((int) config('logistics.scheduling_days', 7))->endOfDay())) {
            return response()->json(['groups' => [], 'message' => 'Shipbubble only accepts a pickup date up to 7 days ahead. For later gift dates, choose seller-managed delivery or request courier rates closer to dispatch.'], 422);
        }

        try {
            $addressData = ['name' => $data['recipient_name'], 'email' => $data['recipient_email'] ?? $customer->email, 'phone' => $data['recipient_phone'], 'address' => trim($data['address'].', '.$data['city'].', '.$data['state'].', Nigeria'.(! empty($data['postal_code']) ? ', '.$data['postal_code'] : ''))];
            $addressHash = hash_hmac('sha256', $customer->id.'|'.mb_strtolower(implode('|', $addressData)), (string) config('app.key'));
            $cachedAddress = LogisticsValidatedAddress::where('customer_id', $customer->id)->where('address_hash', $addressHash)->where('expires_at', '>', now())->first();
            if ($cachedAddress) $deliveryCode = $cachedAddress->provider_address_code;
            else {
                $delivery = $provider->validateAddress($addressData);
                $deliveryCode = $delivery['address_code'] ?? null;
                if (! $deliveryCode) throw ValidationException::withMessages(['address' => 'Shipbubble could not validate this delivery address. Check it and retry.']);
                LogisticsValidatedAddress::updateOrCreate(['address_hash' => $addressHash], ['customer_id' => $customer->id, 'provider' => 'shipbubble', 'provider_address_code' => (string) $deliveryCode, 'address_snapshot' => $addressData, 'validated_at' => now(), 'expires_at' => now()->addDays(30)]);
            }
            $groups = [];
            foreach ($items->groupBy(fn (CustomerCartItem $item): int => (int) $item->listing->seller_profile_id) as $sellerId => $sellerItems) {
                $profile = $sellerItems->first()->listing->sellerProfile;
                $pickup = $profile->pickupAddresses()->where('is_default', true)->first();
                if (! $pickup || ! $pickup->provider_address_code || ! $pickup->provider_validated_at) {
                    $groups[] = ['seller_id' => $sellerId, 'seller' => $profile->business_name, 'error' => 'This seller has not validated a pickup address for courier delivery.', 'options' => []];
                    continue;
                }
                $packageItems = [];
                foreach ($sellerItems as $cartItem) {
                    $listing = $cartItem->listing;
                    if (! in_array('shipbubble', $listing->eligible_delivery_methods ?? [], true)) {
                        throw ValidationException::withMessages(['shipping' => "{$listing->title} is not enabled for Shipbubble courier delivery. Choose another delivery method."]);
                    }
                    if (! $listing->weight_kg || ! $listing->package_length_cm || ! $listing->package_width_cm || ! $listing->package_height_cm || ! $listing->shipping_category_id) {
                        throw ValidationException::withMessages(['shipping' => "{$listing->title} is missing package details for courier delivery."]);
                    }
                    $packageItems[] = ['name' => $listing->title, 'description' => Str::limit($listing->description, 250), 'unit_weight' => (float) $listing->weight_kg, 'unit_amount' => (float) $listing->price, 'quantity' => (int) $cartItem->quantity];
                }
                if ($packageItems === []) { $groups[] = ['seller_id' => $sellerId, 'seller' => $profile->business_name, 'error' => 'This seller has not enabled Shipbubble courier for the products in your bag.', 'options' => []]; continue; }
                $first = $sellerItems->first()->listing;
                if ($sellerItems->pluck('listing.shipping_category_id')->unique()->count() > 1) {
                    throw ValidationException::withMessages(['shipping' => "{$profile->business_name} has products from different courier categories. Split these items into separate orders to get accurate courier pricing."]);
                }
                $pickupDate = $this->pickupDateFor($sellerItems);
                if (Carbon::parse($pickupDate)->gt(now()->addDays((int) config('logistics.scheduling_days', 7))->toDateString())) {
                    throw ValidationException::withMessages(['shipping' => "{$profile->business_name} has more than 7 days of preparation time; courier rates can be requested closer to pickup."]);
                }
                $rates = $provider->rates([
                    'sender_address_code' => (int) $pickup->provider_address_code, 'reciever_address_code' => (int) $deliveryCode,
                    'pickup_date' => $pickupDate, 'category_id' => (int) $first->shipping_category_id,
                    'service_type' => 'pickup', 'package_items' => $packageItems,
                    'package_dimension' => $this->combinedDimensions($sellerItems),
                    'delivery_instructions' => 'Giftmi order: '.$data['recipient_name'],
                ]);
                $options = [];
                foreach (($rates['couriers'] ?? []) as $courier) {
                    if (! is_array($courier) || ($courier['service_type'] ?? 'pickup') !== 'pickup') continue;
                    // Shipbubble's rate_card_amount is the customer price. `total` is what
                    // Shipbubble debits from our wallet and must never be used as checkout price.
                    $amount = (float) ($courier['rate_card_amount'] ?? 0);
                    $walletAmount = (float) ($courier['total'] ?? 0);
                    if ($amount <= 0 || empty($courier['courier_id']) || empty($courier['service_code']) || empty($rates['request_token'])) continue;
                    $deliveryEta = $courier['delivery_eta_time'] ?? null;
                    if (! $deliveryEta || Carbon::parse($deliveryEta)->gt(Carbon::parse($data['requested_delivery_date'])->endOfDay())) continue;
                    $markupPercent = (float) ($settings['logistics_markup_percent'] ?? config('logistics.markup_percent', 0));
                    $handlingFee = (float) ($settings['logistics_handling_fee'] ?? config('logistics.handling_fee', 0));
                    $markup = round($amount * ($markupPercent / 100) + $handlingFee, 2);
                    $quote = LogisticsQuote::create([
                        'uuid' => (string) Str::uuid(), 'customer_id' => $customer->id, 'seller_profile_id' => $profile->id,
                        'pickup_address_id' => $pickup->id, 'provider' => 'shipbubble', 'request_token' => (string) $rates['request_token'],
                        'courier_id' => (string) $courier['courier_id'], 'service_code' => (string) $courier['service_code'],
                        'courier_name' => (string) ($courier['courier_name'] ?? $courier['courier'] ?? 'Courier'),
                        'service_type' => 'pickup', 'amount' => $amount, 'provider_wallet_amount' => $walletAmount, 'markup_amount' => $markup, 'currency' => 'NGN',
                        'pickup_eta' => $courier['pickup_eta_time'] ?? null, 'delivery_eta' => $courier['delivery_eta_time'] ?? null,
                        'expires_at' => now()->addDays((int) config('logistics.scheduling_days', 7)),
                        'checkout_expires_at' => now()->addMinutes((int) config('logistics.quote_lifetime_minutes', 30)),
                        'address_snapshot' => ['delivery_code' => $deliveryCode, 'date' => $data['requested_delivery_date'], 'city' => $data['city'], 'state' => $data['state']],
                        'provider_data' => ['service_type' => $courier['service_type'] ?? null],
                    ]);
                    $options[] = ['id' => $quote->id, 'courier' => $quote->courier_name, 'amount' => $amount + $markup, 'eta' => $quote->delivery_eta, 'pickup_eta' => $quote->pickup_eta];
                }
                usort($options, fn ($a, $b) => $a['amount'] <=> $b['amount']);
                $groups[] = ['seller_id' => $sellerId, 'seller' => $profile->business_name, 'error' => $options ? null : 'No eligible doorstep courier is available for this shipment.', 'options' => $options];
            }
            return response()->json(['groups' => $groups, 'expires_in_minutes' => config('logistics.quote_lifetime_minutes')]);
        } catch (ValidationException $exception) { throw $exception; }
        catch (Throwable $exception) {
            report($exception);
            return response()->json(['message' => 'Courier rates are temporarily unavailable. No estimated or invented delivery prices were added.'], 422);
        }
    }

    private function pickupDateFor($sellerItems): string
    {
        $preparationMinutes = (int) $sellerItems->map(fn (CustomerCartItem $item): int => (int) ($item->listing->preparation_minutes ?? 0))->max();
        $readyAt = now('Africa/Lagos')->addMinutes($preparationMinutes);
        // Shipbubble notes rate requests after 6pm GMT+1 are processed the next day.
        if ($readyAt->hour >= 18) $readyAt->addDay();
        return $readyAt->toDateString();
    }

    private function combinedDimensions($sellerItems): array
    {
        // Quote one seller shipment as a conservative stack of its listed packages.
        // This avoids using only the first item or undercounting multiple units.
        return [
            'length' => (float) $sellerItems->max(fn (CustomerCartItem $item): float => (float) $item->listing->package_length_cm),
            'width' => (float) $sellerItems->max(fn (CustomerCartItem $item): float => (float) $item->listing->package_width_cm),
            'height' => (float) $sellerItems->sum(fn (CustomerCartItem $item): float => (float) $item->listing->package_height_cm * (int) $item->quantity),
        ];
    }
}
