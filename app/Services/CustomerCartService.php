<?php

namespace App\Services;

use App\MarketplaceListingStatus;
use App\MarketplaceListingType;
use App\Models\MarketplaceListing;
use App\Models\User;
use App\SellerApplicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerCartService
{
    /** @param array<int|string, int|string> $guestCart */
    public function mergeGuestCart(Request $request, User $user): void
    {
        $guestCart = $request->session()->get('guest_cart', []);

        if (! is_array($guestCart) || $guestCart === []) {
            return;
        }

        $quantities = [];

        foreach ($guestCart as $listingId => $quantity) {
            if (is_numeric($listingId) && is_numeric($quantity) && (int) $quantity > 0) {
                $quantities[(int) $listingId] = (int) $quantity;
            }
        }

        if ($quantities === []) {
            $request->session()->forget('guest_cart');

            return;
        }

        $listings = MarketplaceListing::query()
            ->with('sellerProfile')
            ->whereKey(array_keys($quantities))
            ->where('status', MarketplaceListingStatus::Published)
            ->whereHas('sellerProfile', fn (Builder $query): Builder => $query->where('status', SellerApplicationStatus::Approved))
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($user, $quantities, $listings): void {
            $cart = $user->customerCart()->firstOrCreate();
            $cart = $cart->newQuery()->lockForUpdate()->findOrFail($cart->id);

            foreach ($quantities as $listingId => $quantity) {
                $listing = $listings->get($listingId);

                if (! $listing) {
                    continue;
                }

                $item = $cart->items()->where('marketplace_listing_id', $listingId)->lockForUpdate()->first();

                if ($listing->type === MarketplaceListingType::Product) {
                    if ($listing->stock_quantity < 1) {
                        continue;
                    }

                    $quantity = min($listing->stock_quantity, $quantity + ($item?->quantity ?? 0));
                } else {
                    $quantity = 1;
                }

                if ($item) {
                    $item->update(['quantity' => $quantity]);
                } else {
                    $cart->items()->create([
                        'marketplace_listing_id' => $listingId,
                        'quantity' => $quantity,
                    ]);
                }
            }
        });

        $request->session()->forget('guest_cart');
    }
}
