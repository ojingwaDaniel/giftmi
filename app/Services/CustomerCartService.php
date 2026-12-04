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
            $this->removeOwnListings($request, $user);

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
            $this->removeOwnListings($request, $user);

            return;
        }

        $listings = MarketplaceListing::query()
            ->with('sellerProfile')
            ->whereKey(array_keys($quantities))
            ->where('status', MarketplaceListingStatus::Published)
            ->whereHas('sellerProfile', fn (Builder $query): Builder => $query->where('status', SellerApplicationStatus::Approved))
            ->get()
            ->keyBy('id');

        $ownProfileId = (int) ($user->sellerProfile?->id ?? 0);
        $removedOwnCount = $ownProfileId
            ? $listings->filter(fn (MarketplaceListing $listing): bool => (int) $listing->seller_profile_id === $ownProfileId)->count()
            : 0;
        if ($ownProfileId) {
            $listings = $listings->reject(fn (MarketplaceListing $listing): bool => (int) $listing->seller_profile_id === $ownProfileId);
        }

        $removedOwnCount += DB::transaction(function () use ($user, $quantities, $listings, $ownProfileId): int {
            $cart = $user->customerCart()->firstOrCreate();
            $cart = $cart->newQuery()->lockForUpdate()->findOrFail($cart->id);
            $removedExistingOwn = 0;
            if ($ownProfileId) {
                $removedExistingOwn = $cart->items()->whereHas('listing', fn (Builder $query) => $query->where('seller_profile_id', $ownProfileId))->delete();
            }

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

            return $removedExistingOwn;
        });

        $request->session()->forget('guest_cart');
        if ($removedOwnCount) {
            $request->session()->flash('cart_notice', 'Your own Giftmi listings were removed from your bag. You can shop from other sellers while signed in.');
        }
    }

    private function removeOwnListings(Request $request, User $user): void
    {
        $sellerProfileId = (int) ($user->sellerProfile?->id ?? 0);
        if (! $sellerProfileId) {
            return;
        }
        $cart = $user->customerCart;
        if (! $cart) {
            return;
        }
        $removed = $cart->items()->whereHas('listing', fn (Builder $query) => $query->where('seller_profile_id', $sellerProfileId))->delete();
        if ($removed) {
            $request->session()->flash('cart_notice', 'Your own Giftmi listings were removed from your bag. You can shop from other sellers while signed in.');
        }
    }
}
