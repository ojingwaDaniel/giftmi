<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\MarketplaceListingStatus;
use App\MarketplaceListingType;
use App\Models\CustomerCart;
use App\Models\MarketplaceListing;
use App\Models\User;
use App\SellerApplicationStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartItemController extends Controller
{
    public function store(Request $request, MarketplaceListing $listing): RedirectResponse|JsonResponse
    {
        $this->ensurePurchasable($listing, $request->user());

        if ($request->user()?->canShop()) {
            $cart = $request->user()->customerCart()->firstOrCreate();

            DB::transaction(function () use ($cart, $listing): void {
                $cart = CustomerCart::query()->lockForUpdate()->findOrFail($cart->id);
                $item = $cart->items()->where('marketplace_listing_id', $listing->id)->lockForUpdate()->first();
                $quantity = $listing->type === MarketplaceListingType::Product
                    ? ($item?->quantity ?? 0) + 1
                    : 1;
                abort_if($listing->type === MarketplaceListingType::Product && $quantity > $listing->stock_quantity, 409, 'There is not enough stock for that quantity.');

                if ($item) {
                    $item->update(['quantity' => $quantity]);

                    return;
                }

                $cart->items()->create([
                    'marketplace_listing_id' => $listing->id,
                    'quantity' => $quantity,
                ]);
            });
        } else {
            $guestCart = $request->session()->get('guest_cart', []);
            $guestCart = is_array($guestCart) ? $guestCart : [];
            $listingKey = (string) $listing->id;
            $quantity = $listing->type === MarketplaceListingType::Product
                ? ((int) ($guestCart[$listingKey] ?? 0)) + 1
                : 1;
            abort_if($listing->type === MarketplaceListingType::Product && $quantity > $listing->stock_quantity, 409, 'There is not enough stock for that quantity.');

            $guestCart[$listingKey] = $quantity;
            $request->session()->put('guest_cart', $guestCart);
        }

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Added to your shopping bag.',
                'cartCount' => $this->cartCount($request),
            ]);
        }

        return back()->with('status', 'Added to your shopping bag.');
    }

    public function update(Request $request, MarketplaceListing $listing): RedirectResponse|JsonResponse
    {
        $this->ensurePurchasable($listing, $request->user());
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.($listing->type === MarketplaceListingType::Product ? $listing->stock_quantity : 1)],
        ]);

        if ($request->user()?->canShop()) {
            $cart = $request->user()->customerCart()->firstOrFail();
            $cartItem = $cart->items()->where('marketplace_listing_id', $listing->id)->firstOrFail();
            $cartItem->update(['quantity' => $validated['quantity']]);
        } else {
            $guestCart = $request->session()->get('guest_cart', []);
            abort_unless(is_array($guestCart) && array_key_exists((string) $listing->id, $guestCart), 404);
            $guestCart[(string) $listing->id] = $validated['quantity'];
            $request->session()->put('guest_cart', $guestCart);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Quantity updated.',
                'quantity' => (int) $validated['quantity'],
                'cartCount' => $this->cartCount($request),
            ]);
        }

        return back()->with('status', 'Your shopping bag has been updated.');
    }

    public function destroy(Request $request, MarketplaceListing $listing): RedirectResponse|JsonResponse
    {
        if ($request->user()?->canShop()) {
            $cart = $request->user()->customerCart()->firstOrFail();
            $cart->items()->where('marketplace_listing_id', $listing->id)->firstOrFail()->delete();
        } else {
            $guestCart = $request->session()->get('guest_cart', []);
            abort_unless(is_array($guestCart) && array_key_exists((string) $listing->id, $guestCart), 404);
            unset($guestCart[(string) $listing->id]);
            $request->session()->put('guest_cart', $guestCart);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Item removed from your shopping bag.',
                'cartCount' => $this->cartCount($request),
            ]);
        }

        return back()->with('status', 'Item removed from your shopping bag.');
    }

    private function ensurePurchasable(MarketplaceListing $listing, ?User $buyer): void
    {
        $listing->loadMissing('sellerProfile');
        abort_unless(
            $listing->status === MarketplaceListingStatus::Published
                && $listing->sellerProfile?->status === SellerApplicationStatus::Approved,
            404,
        );
        abort_if($buyer?->sellerProfile?->is($listing->sellerProfile) ?? false, 403, 'You cannot purchase your own listing.');
        abort_if($listing->type === MarketplaceListingType::Product && $listing->stock_quantity < 1, 409);
    }

    private function cartCount(Request $request): int
    {
        if ($request->user()?->canShop()) {
            return (int) ($request->user()->customerCart?->items()->sum('quantity') ?? 0);
        }

        $guestCart = $request->session()->get('guest_cart', []);

        return is_array($guestCart) ? array_sum($guestCart) : 0;
    }
}
