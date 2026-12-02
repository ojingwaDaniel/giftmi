<?php

namespace App\Services;

use App\Models\DeliveryZone;
use App\Models\MarketplaceListing;
use App\Models\MarketplacePricingSetting;
use Illuminate\Support\Collection;

class CheckoutPricingService
{
    /** @param Collection<int, array{listing: MarketplaceListing, quantity: int}> $items
     *  @return array{subtotal: float, shipping: float, service_fee: float, commission: float, delivery_margin: float, total: float, items: array<int, array<string, mixed>>}
     */
    public function quote(Collection $items, ?DeliveryZone $zone): array
    {
        $settings = MarketplacePricingSetting::query()->pluck('value', 'key');
        $productRate = (float) ($settings['product_commission_rate'] ?? 8);
        $serviceRate = (float) ($settings['service_commission_rate'] ?? 15);
        $serviceFeeRate = (float) ($settings['customer_service_fee_rate'] ?? 1.5);
        $subtotal = 0.0;
        $commission = 0.0;
        $surcharge = 0.0;
        $sellerIds = [];
        $lines = [];

        foreach ($items as $item) {
            $listing = $item['listing'];
            $quantity = (int) $item['quantity'];
            $lineTotal = round((float) $listing->price * $quantity, 2);
            $category = $listing->categoryRecord;
            $commissionRate = $category?->commission_rate !== null
                ? (float) $category->commission_rate
                : ($listing->type->value === 'service' ? $serviceRate : $productRate);
            $commissionAmount = round($lineTotal * $commissionRate / 100, 2);
            $deliverySurcharge = $listing->type->value === 'product'
                ? round((float) ($category?->delivery_surcharge ?? 0) * $quantity, 2)
                : 0.0;
            $subtotal += $lineTotal;
            $commission += $commissionAmount;
            $surcharge += $deliverySurcharge;
            if ($listing->type->value === 'product') {
                $sellerIds[] = $listing->seller_profile_id;
            }
            $lines[] = [
                'listing' => $listing,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
                'commission_rate' => $commissionRate,
                'commission_amount' => $commissionAmount,
                'seller_amount' => round($lineTotal - $commissionAmount, 2),
                'delivery_surcharge' => $deliverySurcharge,
            ];
        }

        $shipping = $sellerIds === [] ? 0.0 : (float) ($zone?->delivery_fee ?? 0) * count(array_unique($sellerIds));
        $shipping = round($shipping + $surcharge, 2);
        $serviceFee = round($subtotal * $serviceFeeRate / 100, 2);
        $deliveryMargin = 0.0;

        return [
            'subtotal' => round($subtotal, 2),
            'shipping' => $shipping,
            'service_fee' => $serviceFee,
            'commission' => round($commission, 2),
            'delivery_margin' => $deliveryMargin,
            'total' => round($subtotal + $shipping + $serviceFee, 2),
            'items' => $lines,
        ];
    }
}
