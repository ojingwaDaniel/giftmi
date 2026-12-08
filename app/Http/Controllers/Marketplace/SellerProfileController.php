<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceListing;
use App\Models\SellerProfile;
use App\SellerApplicationStatus;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SellerProfileController extends Controller
{
    public function index(Request $request): View
    {
        $availableStates = SellerProfile::query()
            ->where('status', SellerApplicationStatus::Approved)
            ->whereNotNull('business_state')
            ->where('business_state', '!=', '')
            ->distinct()
            ->pluck('business_state')
            ->all();
        $states = array_values(array_intersect(config('marketplace.states'), $availableStates));
        $selectedState = $request->query('state');
        if (! in_array($selectedState, $states, true)) {
            $selectedState = null;
        }

        $sellers = SellerProfile::query()
            ->where('status', SellerApplicationStatus::Approved)
            ->when($selectedState, fn ($query) => $query->where('business_state', $selectedState))
            ->with('businessCategory')
            ->withCount(['listings' => fn ($query) => $query->published()])
            ->latest('reviewed_at')
            ->paginate(12)
            ->withQueryString();

        return view('marketplace.sellers.index', compact('sellers', 'states', 'selectedState'));
    }

    public function brandAsset(SellerProfile $sellerProfile, string $asset): StreamedResponse
    {
        abort_unless($sellerProfile->status === SellerApplicationStatus::Approved, 404);

        $path = match ($asset) {
            'logo' => $sellerProfile->business_logo_path,
            'banner' => $sellerProfile->business_banner_path,
            default => null,
        };

        abort_unless($path, 404);

        $disk = $this->existingUploadDisk($path);
        abort_unless($disk, 404);
        try {
            $mimeType = $disk->mimeType($path);
        } catch (Throwable $exception) {
            report($exception);
            abort(404);
        }
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true), 415);

        return $disk->response($path, null, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function __invoke(Request $request, SellerProfile $sellerProfile): View
    {
        abort_unless($sellerProfile->status === SellerApplicationStatus::Approved, 404);

        $sellerProfile->load('businessCategory');
        $listings = $sellerProfile->listings()
            ->published()
            ->with('categoryRecord:id,name,slug')
            ->withAvg(['reviews' => fn ($query) => $query->where('is_visible', true)], 'rating')
            ->withCount(['reviews' => fn ($query) => $query->where('is_visible', true)])
            ->latest('reviewed_at')
            ->get();
        $customer = $request->user();
        if ($customer?->sellerProfile?->is($sellerProfile)) {
            $listings = $listings->reject(fn (MarketplaceListing $listing): bool => $listing->seller_profile_id === $sellerProfile->id)->values();
        }
        $isCustomer = $customer?->canShop() ?? false;
        $isOwnProfile = $customer?->sellerProfile?->is($sellerProfile) ?? false;
        $isFollowing = $isCustomer && ! $isOwnProfile && $customer->followedSellers()->whereKey($sellerProfile->id)->exists();
        $wishlistedListingIds = $isCustomer
            ? ($customer->customerWishlist?->items()->pluck('marketplace_listing_id')->map(fn ($id): int => (int) $id)->all() ?? [])
            : [];

        return view('marketplace.sellers.show', [
            'page' => [
                'sellerId' => $sellerProfile->id,
                'profileUrl' => route('marketplace.sellers.show', $sellerProfile),
                'giftmiLogoUrl' => asset('images/giftmi-wordmark.svg'),
                'name' => $sellerProfile->business_name,
                'description' => $sellerProfile->business_description,
                'category' => $sellerProfile->businessCategory?->name ?? str($sellerProfile->business_category)->replace('-', ' ')->headline()->toString(),
                'city' => $sellerProfile->business_city,
                'state' => $sellerProfile->business_state,
                'logoUrl' => $sellerProfile->business_logo_path ? route('marketplace.sellers.asset', [$sellerProfile, 'logo']) : null,
                'bannerUrl' => $sellerProfile->business_banner_path ? route('marketplace.sellers.asset', [$sellerProfile, 'banner']) : null,
                'listingCount' => $listings->count(),
                'isCustomer' => $isCustomer,
                'isOwnProfile' => $isOwnProfile,
                'isFollowing' => $isFollowing,
                'followUrl' => route('customer.sellers.follow', $sellerProfile),
                'unfollowUrl' => route('customer.sellers.unfollow', $sellerProfile),
                'loginUrl' => route('login'),
                'registerUrl' => route('register', ['account_type' => 'customer']),
                'csrfToken' => csrf_token(),
                'statusMessage' => session('status'),
                'homeUrl' => route('home'),
                'cartUrl' => route('cart.index'),
                'wishlistedListingIds' => $wishlistedListingIds,
                'listings' => $listings->map(fn (MarketplaceListing $listing): array => [
                    'id' => $listing->id,
                    'type' => $listing->type->value,
                    'title' => $listing->title,
                    'description' => $listing->description,
                    'category' => $listing->categoryRecord?->name ?? str($listing->category)->replace('_', ' ')->headline()->toString(),
                    'price' => (float) $listing->price,
                    'stockQuantity' => (int) $listing->stock_quantity,
                    'currency' => $listing->currency,
                    'durationMinutes' => $listing->duration_minutes,
                    'serviceLocation' => $listing->service_location,
                    'rating' => (float) ($listing->reviews_avg_rating ?? 0),
                    'reviewCount' => (int) $listing->reviews_count,
                    'cartUrl' => route('customer.cart.store', $listing),
                    'wishlistUrl' => route('customer.wishlist.store', $listing),
                    'wishlistRemoveUrl' => route('customer.wishlist.destroy', $listing),
                    'imageUrls' => $listing->imageUrls()->all(),
                    'imageUrl' => $listing->imageUrl()
                        ?? asset($listing->type->value === 'product' ? 'images/gift-set.svg' : 'images/event-styling.svg'),
                ])->all(),
            ],
        ]);
    }

    private function existingUploadDisk(string $path): ?FilesystemAdapter
    {
        $diskNames = array_unique([config('filesystems.seller_uploads_disk', 'local'), 'local']);

        foreach ($diskNames as $diskName) {
            try {
                $disk = Storage::disk($diskName);
                if ($disk->exists($path)) {
                    return $disk;
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return null;
    }
}
