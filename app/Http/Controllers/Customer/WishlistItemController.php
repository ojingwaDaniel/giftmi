<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WishlistItemController extends Controller
{
    public function store(Request $request, MarketplaceListing $listing): RedirectResponse|JsonResponse
    {
        Gate::authorize('view', $listing);
        $wishlist = $request->user()->customerWishlist()->firstOrCreate();
        $wishlist->items()->firstOrCreate(['marketplace_listing_id' => $listing->id]);

        return $request->expectsJson() ? response()->json(['saved' => true]) : back()->with('status', 'Saved to your wishlist.');
    }

    public function destroy(Request $request, MarketplaceListing $listing): RedirectResponse|JsonResponse
    {
        $request->user()->customerWishlist?->items()
            ->where('marketplace_listing_id', $listing->id)
            ->delete();

        return $request->expectsJson() ? response()->json(['saved' => false]) : back()->with('status', 'Removed from your wishlist.');
    }
}
