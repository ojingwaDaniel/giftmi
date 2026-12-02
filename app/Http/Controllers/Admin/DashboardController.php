<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\MarketplaceListingStatus;
use App\Models\MarketplaceListing;
use App\Models\SellerProfile;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('viewAny', SellerProfile::class);

        $pendingApplications = SellerProfile::query()
            ->with(['user:id,name,email', 'businessCategory:id,name,slug'])
            ->where('status', 'pending')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (SellerProfile $sellerProfile): array => [
                'id' => $sellerProfile->id,
                'businessName' => $sellerProfile->business_name,
                'ownerName' => $sellerProfile->user->name,
                'email' => $sellerProfile->user->email,
                'category' => $sellerProfile->businessCategory?->name
                    ?? str($sellerProfile->business_category)->replace('_', ' ')->headline()->toString(),
                'submittedAt' => $sellerProfile->created_at->diffForHumans(),
                'url' => route('admin.seller-applications.show', $sellerProfile),
            ]);

        $catalogAvailable = Schema::hasTable('marketplace_listings');
        $pendingListings = $catalogAvailable
            ? MarketplaceListing::query()
                ->where('status', MarketplaceListingStatus::PendingReview)
                ->with('sellerProfile:id,business_name')
                ->latest('submitted_at')
                ->limit(5)
                ->get()
                ->map(fn (MarketplaceListing $listing): array => [
                    'id' => $listing->id,
                    'title' => $listing->title,
                    'type' => $listing->type->value,
                    'businessName' => $listing->sellerProfile->business_name,
                    'price' => $listing->price,
                ])
            : collect();
        $lowRatedSellers = SellerProfile::query()
            ->where('status', 'approved')
            ->whereHas('reviews', fn ($query) => $query->where('is_visible', true), '>=', 3)
            ->withAvg(['reviews' => fn ($query) => $query->where('is_visible', true)], 'rating')
            ->withCount(['reviews' => fn ($query) => $query->where('is_visible', true)])
            ->get(['id', 'business_name'])
            ->filter(fn (SellerProfile $seller): bool => (float) $seller->reviews_avg_rating < 3)
            ->take(8)
            ->map(fn (SellerProfile $seller): array => ['id' => $seller->id, 'name' => $seller->business_name, 'rating' => (float) $seller->reviews_avg_rating, 'reviewCount' => (int) $seller->reviews_count]);

        return view('admin.dashboard', [
            'page' => [
                'adminName' => $request->user()->name,
                'dayLabel' => now()->format('l'),
                'csrfToken' => csrf_token(),
                'logoUrl' => asset('images/merrivanta-wordmark.webp'),
                'homeUrl' => route('home'),
                'logoutUrl' => route('logout'),
                'dashboardUrl' => route('admin.dashboard'),
                'applicationsUrl' => route('admin.seller-applications.index'),
                'listingsUrl' => route('admin.marketplace-listings.index'),
                'customersUrl' => route('admin.customers.index'),
                'sellersUrl' => route('admin.sellers.index'),
                'categoriesUrl' => route('admin.marketplace-taxonomy.index'),
                'ordersUrl' => route('admin.orders.index'),
                'financesUrl' => route('admin.finances.index'),
                'supportUrl' => route('admin.support.index'),
                'catalogAvailable' => $catalogAvailable,
                'stats' => [
                    ['label' => 'Customers', 'value' => User::query()->whereHas('roles', fn ($query) => $query->where('name', 'customer'))->whereDoesntHave('sellerProfile')->count(), 'note' => 'Registered customer accounts'],
                    ['label' => 'Approved sellers', 'value' => SellerProfile::query()->where('status', 'approved')->count(), 'note' => 'Ready to publish listings'],
                    ['label' => 'Seller requests', 'value' => SellerProfile::query()->where('status', 'pending')->count(), 'note' => 'Applications waiting for review'],
                    ['label' => 'Listings in review', 'value' => $catalogAvailable ? MarketplaceListing::query()->where('status', MarketplaceListingStatus::PendingReview)->count() : 0, 'note' => $catalogAvailable ? 'Products and services' : 'Run the listing migration'],
                    ['label' => 'Open support requests', 'value' => SupportTicket::query()->where('status', 'open')->count(), 'note' => 'Customer issues to resolve'],
                ],
                'pendingApplications' => $pendingApplications,
                'pendingListings' => $pendingListings,
                'lowRatedSellers' => $lowRatedSellers,
                'supportTickets' => SupportTicket::query()->with('user:id,name')->where('status', 'open')->latest()->limit(3)->get()->map(fn (SupportTicket $ticket): array => [
                    'id' => $ticket->id,
                    'subject' => $ticket->subject,
                    'customer' => $ticket->user?->name ?? 'Customer',
                    'url' => route('admin.support.index'),
                ]),
                'canReviewListings' => $request->user()->hasPermission('moderate_products'),
            ],
        ]);
    }
}
