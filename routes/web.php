<?php

use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FinancialAnalysisController;
use App\Http\Controllers\Admin\MarketplaceCatalogController;
use App\Http\Controllers\Admin\MarketplaceListingModerationController;
use App\Http\Controllers\Admin\LogisticsController;
use App\Http\Controllers\Admin\MarketplaceTaxonomyController;
use App\Http\Controllers\Admin\OrderManagementController;
use App\Http\Controllers\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Admin\PricingConfigurationController;
use App\Http\Controllers\Admin\SellerApplicationDecisionController;
use App\Http\Controllers\Admin\SellerManagementController;
use App\Http\Controllers\Admin\SellerProfileUpdateController;
use App\Http\Controllers\Admin\SupportTicketController as AdminSupportTicketController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Customer\CartItemController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\LogisticsQuoteController;
use App\Http\Controllers\LogisticsWebhookController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\MarketplaceReviewController;
use App\Http\Controllers\Customer\OrderReceiptController;
use App\Http\Controllers\Customer\SellerFollowController;
use App\Http\Controllers\Customer\SellerReportController;
use App\Http\Controllers\Customer\ShoppingCartController;
use App\Http\Controllers\Customer\SupportTicketController as CustomerSupportTicketController;
use App\Http\Controllers\Customer\WishlistItemController;
use App\Http\Controllers\Marketplace\SellerProfileController;
use App\Http\Controllers\Seller\DashboardController as SellerDashboardController;
use App\Http\Controllers\Seller\FeedbackController as SellerFeedbackController;
use App\Http\Controllers\Seller\MarketplaceListingController as SellerMarketplaceListingController;
use App\Http\Controllers\Seller\OrderController as SellerOrderController;
use App\Http\Controllers\Seller\PayoutController as SellerPayoutController;
use App\Http\Controllers\Seller\ProfileSettingsController;
use App\Http\Controllers\Seller\PickupAddressController;
use App\Http\Controllers\SellerApplicationController;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceOccasion;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $listings = collect();
    $occasions = collect();
    $categories = collect();

    if (Schema::hasTable('marketplace_listings')) {
        $relations = ['sellerProfile:id,business_name'];

        if (Schema::hasTable('marketplace_listing_occasion') && Schema::hasTable('marketplace_occasions')) {
            $relations[] = 'occasions:id,name,slug,icon';
        }

        if (Schema::hasTable('marketplace_categories')) {
            $relations[] = 'categoryRecord:id,name,slug';
        }

        $publishedListings = MarketplaceListing::query()
            ->published()
            ->whereHas('sellerProfile', fn ($query) => $query->where('status', 'approved'))
            ->when(auth()->user()?->sellerProfile, fn ($query, $profile) => $query->where('seller_profile_id', '!=', $profile->id))
            ->with($relations)
            ->withAvg(['reviews' => fn ($query) => $query->where('is_visible', true)], 'rating')
            ->withCount(['reviews' => fn ($query) => $query->where('is_visible', true)]);
        $listings = (clone $publishedListings)
            ->where('type', 'product')
            ->latest('reviewed_at')
            ->limit(8)
            ->get()
            ->merge((clone $publishedListings)
                ->where('type', 'service')
                ->latest('reviewed_at')
                ->limit(8)
                ->get())
            ->map(fn (MarketplaceListing $listing): array => [
                'id' => $listing->id,
                'type' => $listing->type->value,
                'title' => $listing->title,
                'description' => $listing->description,
                'category' => $listing->categoryRecord?->name ?? str($listing->category)->replace('_', ' ')->headline()->toString(),
                'categorySlug' => $listing->category,
                'occasionIds' => $listing->relationLoaded('occasions') ? $listing->occasions->pluck('id')->all() : [],
                'price' => $listing->price,
                'stockQuantity' => (int) $listing->stock_quantity,
                'durationMinutes' => $listing->duration_minutes,
                'serviceLocation' => $listing->service_location,
                'sellerName' => $listing->sellerProfile->business_name,
                'sellerProfileId' => $listing->seller_profile_id,
                'sellerProfileUrl' => route('marketplace.sellers.show', $listing->sellerProfile),
                'cartUrl' => route('customer.cart.store', $listing),
                'wishlistUrl' => route('customer.wishlist.store', $listing),
                'wishlistRemoveUrl' => route('customer.wishlist.destroy', $listing),
                'followUrl' => route('customer.sellers.follow', $listing->seller_profile_id),
                'unfollowUrl' => route('customer.sellers.unfollow', $listing->seller_profile_id),
                'rating' => (float) ($listing->reviews_avg_rating ?? 0),
                'reviewCount' => (int) $listing->reviews_count,
                'imageUrls' => $listing->imageUrls(),
                'imageUrl' => $listing->imageUrl()
                    ?? asset($listing->type->value === 'product' ? 'images/gift-set.svg' : 'images/event-styling.svg'),
            ]);
    }

    if (Schema::hasTable('marketplace_occasions')) {
        $occasions = MarketplaceOccasion::query()
            ->with('categories:id,name,slug')
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhereDate('starts_at', '<=', today()))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', today()))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'note', 'icon', 'image_path'])
            ->map(function (MarketplaceOccasion $occasion): array {
                $imageUrl = $occasion->image_url;

                return [
                    'id' => $occasion->id,
                    'name' => $occasion->name,
                    'note' => $occasion->note,
                    'icon' => $occasion->icon,
                    'imageUrl' => $imageUrl,
                    'categoryNames' => $occasion->categories->pluck('name')->all(),
                    'categorySlugs' => $occasion->categories->pluck('slug')->all(),
                ];
            });
    }

    if (Schema::hasTable('marketplace_categories')) {
        $categories = MarketplaceCategory::query()
            ->where('is_active', true)
            ->whereIn('category_type', ['product', 'both'])
            ->orderBy('is_seasonal')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['slug', 'name', 'is_seasonal'])
            ->map(fn (MarketplaceCategory $category): array => [
                'slug' => $category->slug,
                'name' => $category->name,
                'isSeasonal' => $category->is_seasonal,
            ]);
    }

    return view('welcome', [
        'page' => [
            'isAuthenticated' => auth()->check(),
            'userName' => auth()->user()?->name ?? '',
            'accountDashboardUrl' => auth()->check()
                ? (auth()->user()->hasRole('administrator') || auth()->user()->hasRole('super_administrator')
                    ? route('admin.dashboard')
                    : ((auth()->user()->hasRole('seller') || auth()->user()->sellerProfile()->exists())
                        ? route('seller.dashboard')
                        : route('customer.dashboard')))
                : route('login'),
            'canShop' => auth()->user()?->canShop() ?? false,
            'wishlistUrl' => auth()->user()?->canShop() ? route('customer.dashboard').'#wishlist' : route('login'),
            'wishlistCount' => auth()->user()?->canShop() ? (int) (auth()->user()->customerWishlist?->items()->count() ?? 0) : 0,
            'wishlistedListingIds' => auth()->user()?->canShop() ? (auth()->user()->customerWishlist?->items()->pluck('marketplace_listing_id')->map(fn ($id): int => (int) $id)->all() ?? []) : [],
            'followedSellerIds' => auth()->user()?->canShop() ? auth()->user()->followedSellers()->pluck('seller_profiles.id')->map(fn ($id): int => (int) $id)->all() : [],
            'cartUrl' => route('cart.index'),
            'cartCount' => auth()->user()?->canShop()
                ? (int) (auth()->user()->customerCart?->items()
                    ->whereHas('listing', fn ($query) => $query->when(auth()->user()->sellerProfile, fn ($listings, $profile) => $listings->where('seller_profile_id', '!=', $profile->id)))
                    ->sum('quantity') ?? 0)
                : (is_array(session('guest_cart')) ? array_sum(session('guest_cart', [])) : 0),
            'statusMessage' => session('status'),
            'homeUrl' => route('home'),
            'logoUrl' => asset('images/giftmi-wordmark.svg'),
            'loginUrl' => route('login'),
            'registerUrl' => route('register'),
            'logoutUrl' => route('logout'),
            'isAdministrator' => auth()->user()?->hasRole('administrator') || auth()->user()?->hasRole('super_administrator'),
            'sellerApplicationUrl' => auth()->user()?->hasRole('administrator') || auth()->user()?->hasRole('super_administrator')
                ? route('admin.dashboard')
                : (auth()->check()
                    ? route('seller.application.create')
                    : route('register', ['account_type' => 'seller'])),
            'sellersUrl' => route('marketplace.sellers.index'),
            'csrfToken' => csrf_token(),
            'initialSearch' => request()->string('q')->toString(),
            'listings' => $listings,
            'occasionFilterUrl' => route('home'),
            'occasions' => $occasions,
            'categories' => $categories,
        ],
    ]);
})->name('home');

Route::get('/makers', [SellerProfileController::class, 'index'])
    ->name('marketplace.sellers.index');
Route::get('/makers/{sellerProfile}/assets/{asset}', [SellerProfileController::class, 'brandAsset'])
    ->whereIn('asset', ['logo', 'banner'])
    ->name('marketplace.sellers.asset');
Route::get('/makers/{sellerProfile}', SellerProfileController::class)
    ->name('marketplace.sellers.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')->name('logout');

Route::get('/cart', [ShoppingCartController::class, 'index'])->name('cart.index');
Route::get('/checkout', CheckoutController::class)->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'place'])->middleware('auth')->name('checkout.place');
Route::post('/checkout/logistics/quotes', LogisticsQuoteController::class)->middleware(['auth', 'throttle:10,1'])->name('checkout.logistics.quotes');
Route::get('/checkout/paystack/callback', [CheckoutController::class, 'callback'])->middleware('auth')->name('checkout.callback');
Route::get('/customer/orders/{order}/continue', [CheckoutController::class, 'continueOrder'])->middleware(['auth', 'role:customer,seller'])->name('customer.orders.continue');
Route::post('/webhooks/paystack', [CheckoutController::class, 'webhook'])->name('webhooks.paystack');
Route::post('/webhooks/shipbubble', LogisticsWebhookController::class)->middleware('throttle:60,1')->name('webhooks.shipbubble');
Route::post('/cart/{listing}', [CartItemController::class, 'store'])->name('customer.cart.store');
Route::patch('/cart/{listing}', [CartItemController::class, 'update'])->name('customer.cart.update');
Route::delete('/cart/{listing}', [CartItemController::class, 'destroy'])->name('customer.cart.destroy');

Route::middleware('auth')->group(function (): void {
    Route::get('/seller/dashboard', SellerDashboardController::class)
        ->name('seller.dashboard');
    Route::get('/seller/profile/settings', [ProfileSettingsController::class, 'edit'])->middleware('role:seller')->name('seller.profile.edit');
    Route::get('/seller/pickup-addresses', [PickupAddressController::class, 'index'])->middleware('role:seller')->name('seller.pickup-addresses.index');
    Route::post('/seller/pickup-addresses', [PickupAddressController::class, 'store'])->middleware('role:seller')->name('seller.pickup-addresses.store');
    Route::put('/seller/pickup-addresses/{pickupAddress}', [PickupAddressController::class, 'update'])->middleware('role:seller')->name('seller.pickup-addresses.update');
    Route::post('/seller/pickup-addresses/{pickupAddress}/validate', [PickupAddressController::class, 'validateAddress'])->middleware(['role:seller', 'throttle:10,60'])->name('seller.pickup-addresses.validate');
    Route::post('/seller/pickup-addresses/{pickupAddress}/default', [PickupAddressController::class, 'makeDefault'])->middleware('role:seller')->name('seller.pickup-addresses.default');
    Route::put('/seller/profile/settings', [ProfileSettingsController::class, 'update'])->middleware('role:seller')->name('seller.profile.update');
    Route::get('/seller/profile/assets/{asset}', [ProfileSettingsController::class, 'preview'])->middleware('role:seller')->name('seller.profile.asset');
    Route::get('/seller/orders', [SellerOrderController::class, 'index'])->middleware('role:seller')->name('seller.orders.index');
    Route::patch('/seller/orders/{sellerOrder}/status', [SellerOrderController::class, 'updateStatus'])->middleware('role:seller')->name('seller.orders.status');
    Route::post('/seller/orders/{sellerOrder}/ready-for-pickup', [SellerOrderController::class, 'readyForPickup'])->middleware(['role:seller', 'throttle:10,1'])->name('seller.orders.ready-for-pickup');
    Route::post('/seller/feedback', [SellerFeedbackController::class, 'store'])->middleware('role:seller')->name('seller.feedback.store');
    Route::get('/seller/payouts', [SellerPayoutController::class, 'index'])->middleware('role:seller')->name('seller.payouts.index');
    Route::put('/seller/payouts/bank', [SellerPayoutController::class, 'saveBank'])->middleware('role:seller')->name('seller.payouts.bank');
    Route::post('/seller/payouts', [SellerPayoutController::class, 'requestPayout'])->middleware('role:seller')->name('seller.payouts.store');
    Route::get('/seller/listings/import', [SellerMarketplaceListingController::class, 'import'])->middleware('role:seller')->name('seller.listings.import');
    Route::get('/seller/listings/import-template', [SellerMarketplaceListingController::class, 'importTemplate'])->middleware('role:seller')->name('seller.listings.import-template');
    Route::post('/seller/listings/import', [SellerMarketplaceListingController::class, 'importCsv'])->middleware('role:seller')->name('seller.listings.import-store');
    Route::resource('seller/listings', SellerMarketplaceListingController::class)
        ->parameters(['listings' => 'listing'])
        ->names('seller.listings')
        ->except(['show'])
        ->middleware('role:seller');
    Route::get('/seller/application', [SellerApplicationController::class, 'create'])
        ->name('seller.application.create');
    Route::post('/seller/application', [SellerApplicationController::class, 'store'])
        ->name('seller.application.store');

    Route::get('/customer/dashboard', CustomerDashboardController::class)
        ->middleware('role:customer,seller')
        ->name('customer.dashboard');
    Route::post('/customer/wishlist/{listing}', [WishlistItemController::class, 'store'])
        ->middleware('role:customer,seller')
        ->name('customer.wishlist.store');
    Route::delete('/customer/wishlist/{listing}', [WishlistItemController::class, 'destroy'])
        ->middleware('role:customer,seller')
        ->name('customer.wishlist.destroy');
    Route::post('/customer/sellers/{sellerProfile}/follow', [SellerFollowController::class, 'store'])->middleware('role:customer,seller')->name('customer.sellers.follow');
    Route::delete('/customer/sellers/{sellerProfile}/follow', [SellerFollowController::class, 'destroy'])->middleware('role:customer,seller')->name('customer.sellers.unfollow');
    Route::post('/customer/order-items/{orderItem}/review', [MarketplaceReviewController::class, 'store'])->middleware('role:customer,seller')->name('customer.reviews.store');
    Route::post('/customer/seller-orders/{sellerOrder}/report', [SellerReportController::class, 'store'])->middleware(['role:customer,seller', 'throttle:5,60'])->name('customer.seller-reports.store');
    Route::get('/customer/orders/{order}/receipt', [OrderReceiptController::class, 'show'])
        ->middleware('role:customer,seller')->name('customer.orders.receipt');
    Route::get('/customer/orders/{order}/receipt/download', [OrderReceiptController::class, 'download'])
        ->middleware('role:customer,seller')->name('customer.orders.receipt.download');
    Route::post('/customer/seller-orders/{sellerOrder}/confirm-delivery', [OrderReceiptController::class, 'confirmDelivery'])
        ->middleware('role:customer,seller')->name('customer.orders.confirm-delivery');
    Route::post('/customer/support', [CustomerSupportTicketController::class, 'store'])
        ->middleware('role:customer,seller')->name('customer.support.store');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:administrator,super_administrator'])->group(function (): void {
    Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('/orders', [OrderManagementController::class, 'index'])->name('orders.index');
    Route::get('/logistics', [LogisticsController::class, 'index'])->name('logistics.index');
    Route::post('/logistics/shipments/{shipment}/reconcile', [LogisticsController::class, 'reconcile'])->middleware('throttle:10,1')->name('logistics.reconcile');
    Route::post('/logistics/shipments/{shipment}/cancel', [LogisticsController::class, 'cancel'])->middleware('throttle:5,1')->name('logistics.cancel');
    Route::get('/financial-analysis', FinancialAnalysisController::class)->name('finances.index');
    Route::get('/payouts', [AdminPayoutController::class, 'index'])->name('payouts.index');
    Route::post('/payouts/{sellerPayoutRequest}/dispatch', [AdminPayoutController::class, 'dispatch'])->name('payouts.dispatch');
    Route::post('/payouts/{sellerPayoutRequest}/finalize', [AdminPayoutController::class, 'finalize'])->name('payouts.finalize');
    Route::get('/support', [AdminSupportTicketController::class, 'index'])->name('support.index');
    Route::patch('/support/{supportTicket}', [AdminSupportTicketController::class, 'reply'])->name('support.reply');
    Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
    Route::get('/sellers', [SellerManagementController::class, 'index'])->name('sellers.index');
    Route::patch('/sellers/{sellerProfile}/location', [SellerManagementController::class, 'updateLocation'])->name('sellers.location.update');
    Route::post('/sellers/{sellerProfile}/suspend', [SellerManagementController::class, 'suspend'])->name('sellers.suspend');
    Route::post('/sellers/{sellerProfile}/reinstate', [SellerManagementController::class, 'reinstate'])->name('sellers.reinstate');
    Route::get('/marketplace-taxonomy', [MarketplaceTaxonomyController::class, 'index'])->name('marketplace-taxonomy.index');
    Route::get('/pricing', [PricingConfigurationController::class, 'index'])->name('pricing.index');
    Route::put('/pricing/settings', [PricingConfigurationController::class, 'updateSettings'])->name('pricing.settings');
    Route::put('/pricing/logistics', [PricingConfigurationController::class, 'updateLogistics'])->name('pricing.logistics');
    Route::post('/pricing/zones', [PricingConfigurationController::class, 'storeZone'])->name('pricing.zones.store');
    Route::post('/pricing/zones/{deliveryZone}/toggle', [PricingConfigurationController::class, 'toggleZone'])->name('pricing.zones.toggle');
    Route::put('/pricing/categories/{marketplaceCategory}', [PricingConfigurationController::class, 'updateCategory'])->name('pricing.categories.update');
    Route::post('/marketplace-taxonomy/categories', [MarketplaceTaxonomyController::class, 'storeCategory'])->name('marketplace-taxonomy.categories.store');
    Route::put('/marketplace-taxonomy/categories/{marketplaceCategory}', [MarketplaceTaxonomyController::class, 'updateCategory'])->name('marketplace-taxonomy.categories.update');
    Route::delete('/marketplace-taxonomy/categories/{marketplaceCategory}', [MarketplaceTaxonomyController::class, 'destroyCategory'])->name('marketplace-taxonomy.categories.destroy');
    Route::post('/marketplace-taxonomy/categories/{marketplaceCategory}/toggle', [MarketplaceTaxonomyController::class, 'toggleCategory'])->name('marketplace-taxonomy.categories.toggle');
    Route::post('/marketplace-taxonomy/occasions', [MarketplaceTaxonomyController::class, 'storeOccasion'])->name('marketplace-taxonomy.occasions.store');
    Route::put('/marketplace-taxonomy/occasions/{marketplaceOccasion}', [MarketplaceTaxonomyController::class, 'updateOccasion'])->name('marketplace-taxonomy.occasions.update');
    Route::delete('/marketplace-taxonomy/occasions/{marketplaceOccasion}', [MarketplaceTaxonomyController::class, 'destroyOccasion'])->name('marketplace-taxonomy.occasions.destroy');
    Route::post('/marketplace-taxonomy/occasions/{marketplaceOccasion}/toggle', [MarketplaceTaxonomyController::class, 'toggleOccasion'])->name('marketplace-taxonomy.occasions.toggle');
    Route::get('/marketplace-listings', [MarketplaceListingModerationController::class, 'index'])
        ->name('marketplace-listings.index');
    Route::get('/catalog', [MarketplaceCatalogController::class, 'index'])->name('catalog.index');
    Route::patch('/catalog/{listing}/occasions', [MarketplaceCatalogController::class, 'updateOccasions'])->name('catalog.occasions.update');
    Route::post('/marketplace-listings/{listing}/review', [MarketplaceListingModerationController::class, 'review'])
        ->name('marketplace-listings.review');
    Route::get('/seller-applications', [App\Http\Controllers\Admin\SellerApplicationController::class, 'index'])
        ->name('seller-applications.index');
    Route::get('/seller-profile-updates', [SellerProfileUpdateController::class, 'index'])->name('seller-profile-updates.index');
    Route::get('/seller-profile-updates/{sellerProfile}/assets/{asset}', [SellerProfileUpdateController::class, 'preview'])->name('seller-profile-updates.assets.preview');
    Route::post('/seller-profile-updates/{sellerProfile}/approve', [SellerProfileUpdateController::class, 'approve'])->name('seller-profile-updates.approve');
    Route::post('/seller-profile-updates/{sellerProfile}/reject', [SellerProfileUpdateController::class, 'reject'])->name('seller-profile-updates.reject');
    Route::get('/seller-applications/{sellerProfile}', [App\Http\Controllers\Admin\SellerApplicationController::class, 'show'])
        ->name('seller-applications.show');
    Route::get('/seller-applications/{sellerProfile}/documents/{document}', [App\Http\Controllers\Admin\SellerApplicationController::class, 'downloadDocument'])
        ->name('seller-applications.documents.download');
    Route::get('/seller-applications/{sellerProfile}/documents/{document}/preview', [App\Http\Controllers\Admin\SellerApplicationController::class, 'previewDocument'])
        ->name('seller-applications.documents.preview');
    Route::get('/seller-applications/{sellerProfile}/brand-assets/{asset}/preview', [App\Http\Controllers\Admin\SellerApplicationController::class, 'previewBrandAsset'])
        ->name('seller-applications.brand-assets.preview');
    Route::post('/seller-applications/{sellerProfile}/approve', [SellerApplicationDecisionController::class, 'approve'])
        ->name('seller-applications.approve');
    Route::post('/seller-applications/{sellerProfile}/reject', [SellerApplicationDecisionController::class, 'reject'])
        ->name('seller-applications.reject');
});
