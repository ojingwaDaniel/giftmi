<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\MarketplaceListingStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $sellerProfile = $request->user()->sellerProfile()->with('businessCategory')->firstOrFail();
        $listingCount = $sellerProfile->listings()->count();
        $publishedListingCount = $sellerProfile->listings()
            ->where('status', 'published')
            ->count();
        $latestListing = $sellerProfile->listings()->latest('updated_at')->first();
        $latestRejectedListing = $latestListing?->status === MarketplaceListingStatus::Rejected
            ? [
                'title' => $latestListing->title,
                'type' => $latestListing->type->value,
                'reviewNotes' => $latestListing->review_notes,
            ]
            : null;
        $outOfStockListings = $sellerProfile->listings()
            ->where('status', MarketplaceListingStatus::Published)
            ->where('type', 'product')
            ->where('stock_quantity', 0)
            ->latest('updated_at')
            ->get(['id', 'title'])
            ->map(fn ($listing): array => [
                'id' => $listing->id,
                'title' => $listing->title,
                'editUrl' => route('seller.listings.edit', $listing),
            ])
            ->all();

        return view('seller.dashboard', [
            'sellerProfile' => $sellerProfile,
            'listingCount' => $listingCount,
            'publishedListingCount' => $publishedListingCount,
            'latestRejectedListing' => $latestRejectedListing,
            'outOfStockListings' => $outOfStockListings,
            'ordersCount' => $sellerProfile->sellerOrders()->whereHas('order', fn ($query) => $query->where('payment_status', 'paid'))->count(),
            'newOrdersCount' => $sellerProfile->sellerOrders()->whereNull('seller_viewed_at')->whereHas('order', fn ($query) => $query->where('payment_status', 'paid'))->count(),
            'listingIndexUrl' => route('seller.listings.index'),
            'ordersUrl' => route('seller.orders.index'),
            'payoutUrl' => route('seller.payouts.index'),
            'applicationUrl' => route('seller.application.create'),
            'profileSettingsUrl' => route('seller.profile.edit'),
            'publicProfileUrl' => route('marketplace.sellers.show', $sellerProfile),
        ]);
    }
}
