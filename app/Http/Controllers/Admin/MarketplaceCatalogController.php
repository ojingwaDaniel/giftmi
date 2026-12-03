<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\MarketplaceListingStatus;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceOccasion;
use App\Models\SellerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MarketplaceCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeCatalog($request);

        $statusValues = array_map(fn (MarketplaceListingStatus $status): string => $status->value, MarketplaceListingStatus::cases());
        $filters = $request->validate([
            'category' => ['nullable', 'string', Rule::exists('marketplace_categories', 'slug')],
            'occasion' => ['nullable', 'integer', Rule::exists('marketplace_occasions', 'id')],
            'seller' => ['nullable', 'integer', Rule::exists('seller_profiles', 'id')],
            'status' => ['nullable', 'string', Rule::in($statusValues)],
        ]);

        $listings = MarketplaceListing::query()
            ->with([
                'sellerProfile:id,business_name',
                'categoryRecord:id,name,slug',
                'occasions:id,name,icon',
            ])
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['occasion'] ?? null, fn ($query, $occasion) => $query->whereHas('occasions', fn ($occasions) => $occasions->whereKey($occasion)))
            ->when($filters['seller'] ?? null, fn ($query, $seller) => $query->where('seller_profile_id', $seller))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.catalog.index', [
            'listings' => $listings,
            'categories' => MarketplaceCategory::query()->orderBy('name')->get(['name', 'slug']),
            'occasions' => MarketplaceOccasion::query()->orderBy('name')->get(['id', 'name', 'icon', 'is_active']),
            'sellers' => SellerProfile::query()->orderBy('business_name')->get(['id', 'business_name']),
            'filters' => $filters,
            'statuses' => MarketplaceListingStatus::cases(),
        ]);
    }

    public function updateOccasions(Request $request, MarketplaceListing $listing): RedirectResponse
    {
        $this->authorizeCatalog($request);
        $validated = $request->validate([
            'occasions' => ['nullable', 'array', 'max:8'],
            'occasions.*' => ['required', 'integer', 'distinct', Rule::exists('marketplace_occasions', 'id')],
        ]);

        DB::transaction(function () use ($listing, $validated): void {
            $lockedListing = MarketplaceListing::query()->lockForUpdate()->findOrFail($listing->id);
            $lockedListing->occasions()->sync($validated['occasions'] ?? []);
        });

        return back()->with('status', 'Listing occasions updated.');
    }

    private function authorizeCatalog(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('manage_marketplace'), 403);
    }
}
