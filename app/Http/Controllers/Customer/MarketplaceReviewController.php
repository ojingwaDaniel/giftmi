<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceReview;
use App\Models\OrderItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MarketplaceReviewController extends Controller
{
    public function store(Request $request, OrderItem $orderItem): RedirectResponse
    {
        $item = OrderItem::query()->whereHas('order', fn ($query) => $query->where('user_id', $request->user()->id)->where('payment_status', 'paid'))
            ->whereHas('sellerOrder', fn ($query) => $query->whereNotNull('customer_confirmed_at'))
            ->findOrFail($orderItem->id);
        $validated = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'body' => ['required', 'string', 'min:10', 'max:2000']]);
        MarketplaceReview::query()->updateOrCreate(['order_item_id' => $item->id], [
            'user_id' => $request->user()->id,
            'marketplace_listing_id' => $item->marketplace_listing_id,
            'rating' => $validated['rating'],
            'body' => $validated['body'],
            'is_visible' => true,
        ]);

        return back()->with('status', 'Thank you. Your review has been saved.');
    }
}
