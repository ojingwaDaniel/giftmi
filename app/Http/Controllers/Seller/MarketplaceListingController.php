<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\MarketplaceListingRequest;
use App\MarketplaceListingStatus;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceOccasion;
use App\Services\ListingImageStorage;
use App\Services\ListingSubmissionSnapshot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MarketplaceListingController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', MarketplaceListing::class);

        $sellerProfile = $request->user()->sellerProfile;
        $listingPage = $sellerProfile->listings()->with(['occasions:id,name', 'categoryRecord:id,name,slug'])->latest()->paginate(20);
        $listings = $listingPage->getCollection()->map(fn (MarketplaceListing $listing): array => [
            'id' => $listing->id,
            'type' => $listing->type->value,
            'title' => $listing->title,
            'category' => $listing->categoryRecord?->name ?? str($listing->category)->replace('_', ' ')->headline()->toString(),
            'occasionIds' => $listing->occasions->pluck('id')->all(),
            'price' => $listing->price,
            'status' => $listing->status->value,
            'stockQuantity' => $listing->stock_quantity,
            'needsRestock' => $listing->type->value === 'product' && $listing->status === MarketplaceListingStatus::Published && (int) $listing->stock_quantity === 0,
            'reviewNotes' => $listing->review_notes,
            'imageUrl' => $listing->imageUrl(),
            'imageUrls' => $listing->imageUrls(),
            'canEdit' => in_array($listing->status, [
                MarketplaceListingStatus::Draft,
                MarketplaceListingStatus::Rejected,
                MarketplaceListingStatus::Published,
            ], true),
            'canDelete' => in_array($listing->status, [
                MarketplaceListingStatus::Draft,
                MarketplaceListingStatus::Rejected,
            ], true),
            'editUrl' => route('seller.listings.edit', $listing),
            'deleteUrl' => route('seller.listings.destroy', $listing),
        ])->values();

        return view('seller.listings.index', [
            'page' => [
                'mode' => 'index',
                'listings' => $listings,
                'createUrl' => route('seller.listings.create'),
                'importUrl' => route('seller.listings.import'),
                'templateUrl' => route('seller.listings.import-template'),
                'dashboardUrl' => route('seller.dashboard'),
                'customerOrdersUrl' => route('customer.dashboard').'#orders',
                'listingIndexUrl' => route('seller.listings.index'),
                'ordersUrl' => route('seller.orders.index'),
                'pickupAddressesUrl' => route('seller.pickup-addresses.index'),
                'payoutUrl' => route('seller.payouts.index'),
                'applicationUrl' => route('seller.application.create'),
                'isSellerApproved' => true,
                'csrfToken' => csrf_token(),
                'statusMessage' => session('status'),
                'homeUrl' => route('home'),
                'logoutUrl' => route('logout'),
                'logoUrl' => asset('images/giftmi-wordmark.svg'),
                'pagination' => [
                    'currentPage' => $listingPage->currentPage(),
                    'lastPage' => $listingPage->lastPage(),
                    'previousUrl' => $listingPage->previousPageUrl(),
                    'nextUrl' => $listingPage->nextPageUrl(),
                ],
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', MarketplaceListing::class);

        return $this->formView();
    }

    public function import(): View
    {
        Gate::authorize('create', MarketplaceListing::class);
        $sellerProfile = auth()->user()->sellerProfile()->firstOrFail();
        $categoryTypes = match ($sellerProfile->business_type) {
            'products' => ['product', 'both'],
            'services' => ['service', 'both'],
            default => ['product', 'service', 'both'],
        };

        return view('seller.listings.index', [
            'page' => [
                'mode' => 'import',
                'dashboardUrl' => route('seller.dashboard'),
                'customerOrdersUrl' => route('customer.dashboard').'#orders',
                'listingIndexUrl' => route('seller.listings.index'),
                'applicationUrl' => route('seller.application.create'),
                'ordersUrl' => route('seller.orders.index'),
                'pickupAddressesUrl' => route('seller.pickup-addresses.index'),
                'payoutUrl' => route('seller.payouts.index'),
                'homeUrl' => route('home'),
                'logoutUrl' => route('logout'),
                'logoUrl' => asset('images/giftmi-wordmark.svg'),
                'importUrl' => route('seller.listings.import-store'),
                'templateUrl' => route('seller.listings.import-template'),
                'availableCategories' => MarketplaceCategory::query()->where('is_active', true)->whereIn('category_type', $categoryTypes)->orderBy('name')->get(['name', 'slug'])->map(fn (MarketplaceCategory $category): array => ['name' => $category->name, 'slug' => $category->slug])->all(),
                'isSellerApproved' => true,
                'csrfToken' => csrf_token(),
                'errors' => session('errors')?->getBag('default')->toArray() ?? [],
                'statusMessage' => session('status'),
            ],
        ]);
    }

    public function importTemplate(): StreamedResponse
    {
        Gate::authorize('create', MarketplaceListing::class);
        $columns = ['type', 'title', 'description', 'category', 'price', 'sku', 'stock_quantity', 'duration_minutes', 'service_location', 'availability_notes', 'weight_kg', 'package_length_cm', 'package_width_cm', 'package_height_cm', 'shipping_category_id', 'preparation_minutes', 'eligible_delivery_methods', 'is_fragile', 'is_perishable'];

        return response()->streamDownload(function () use ($columns): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $columns);
            fclose($output);
        }, 'giftmi-listings-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importCsv(Request $request): RedirectResponse
    {
        Gate::authorize('create', MarketplaceListing::class);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv', 'max:2048']]);
        $sellerProfile = $request->user()->sellerProfile()->firstOrFail();
        $allowedTypes = match ($sellerProfile->business_type) {
            'products' => ['product'],
            'services' => ['service'],
            default => ['product', 'service'],
        };
        $requiredColumns = ['type', 'title', 'description', 'category', 'price', 'sku', 'stock_quantity', 'duration_minutes', 'service_location', 'availability_notes'];
        $handle = fopen($request->file('file')->getRealPath(), 'rb');
        abort_unless(is_resource($handle), 422, 'The uploaded spreadsheet could not be read.');
        $headers = fgetcsv($handle, null, ',', '"', '');

        if (is_array($headers) && isset($headers[0])) {
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
        }

        $shippingColumns = ['weight_kg', 'package_length_cm', 'package_width_cm', 'package_height_cm', 'shipping_category_id', 'preparation_minutes', 'eligible_delivery_methods', 'is_fragile', 'is_perishable'];
        if ($headers !== $requiredColumns && $headers !== [...$requiredColumns, ...$shippingColumns]) {
            fclose($handle);

            return back()->withErrors(['file' => 'Use the downloaded template with its original column names and order.']);
        }

        $rows = [];
        $errors = [];
        $rowNumber = 1;
        $seenSkus = [];
        while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $rowNumber++;
            if ($values === [null] || count(array_filter($values, fn ($value): bool => trim((string) $value) !== '')) === 0) {
                continue;
            }
            if (count($values) !== count($headers)) {
                $errors[] = "Row {$rowNumber}: The row has a different number of columns from the template.";

                continue;
            }
            if (count($rows) >= 100) {
                $errors[] = 'A maximum of 100 listings can be uploaded at one time.';
                break;
            }

            $row = array_combine($headers, array_map(fn ($value): string => trim((string) $value), $values));
            $rawType = Str::lower(trim($row['type']));
            $type = match ($rawType) {
                'product', 'products', 'physical product', 'physical products' => 'product',
                'service', 'services' => 'service',
                default => $rawType,
            };
            $row['type'] = $type;

            if (! in_array($type, $allowedTypes, true)) {
                $errors[] = "Row {$rowNumber}: Type must be product or service supported by this seller.";

                continue;
            }

            $categoryInput = preg_replace('/[\\s\\p{Z}]+/u', ' ', trim($row['category'])) ?? trim($row['category']);
            $categorySlug = Str::slug($categoryInput);
            $category = MarketplaceCategory::query()
                ->where('is_active', true)
                ->whereIn('category_type', [$type, 'both'])
                ->where(fn ($query) => $query->whereRaw('LOWER(slug) = ?', [mb_strtolower($categorySlug)])
                    ->orWhereRaw('LOWER(slug) = ?', [mb_strtolower($categoryInput)])
                    ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($categoryInput)]))
                ->first(['slug']);

            if (! $category) {
                $availableCategories = MarketplaceCategory::query()
                    ->where('is_active', true)
                    ->whereIn('category_type', [$type, 'both'])
                    ->orderBy('name')
                    ->pluck('name')
                    ->implode(', ');
                $errors[] = "Row {$rowNumber}: '{$categoryInput}' is not an active category for {$type}. Available categories: ".($availableCategories ?: 'none').'.';

                continue;
            }

            $row['category'] = $category->slug;
            $validator = Validator::make($row, [
                'type' => ['required', Rule::in($allowedTypes)],
                'title' => ['required', 'string', 'max:180'],
                'description' => ['required', 'string', 'max:5000'],
                'category' => ['required', Rule::exists('marketplace_categories', 'slug')->where('is_active', true)->whereIn('category_type', [$type, 'both'])],
                'price' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
                'sku' => ['nullable', 'string', 'max:64', Rule::unique('marketplace_listings', 'sku')->where('seller_profile_id', $sellerProfile->id)],
                'stock_quantity' => ['required_if:type,product', 'nullable', 'integer', 'min:0', 'max:1000000'],
                'duration_minutes' => ['required_if:type,service', 'nullable', 'integer', 'min:1', 'max:1440'],
                'service_location' => ['required_if:type,service', 'nullable', 'string', 'max:150'],
                'availability_notes' => ['nullable', 'string', 'max:2000'],
                'weight_kg' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
                'package_length_cm' => ['nullable', 'numeric', 'gt:0', 'max:10000'],
                'package_width_cm' => ['nullable', 'numeric', 'gt:0', 'max:10000'],
                'package_height_cm' => ['nullable', 'numeric', 'gt:0', 'max:10000'],
                'shipping_category_id' => ['nullable', 'integer', 'min:1'],
                'preparation_minutes' => ['nullable', 'integer', 'min:0', 'max:10080'],
                'eligible_delivery_methods' => ['nullable', 'string', 'max:100'],
                'is_fragile' => ['nullable', Rule::in(['0', '1', 'yes', 'no', 'true', 'false'])],
                'is_perishable' => ['nullable', Rule::in(['0', '1', 'yes', 'no', 'true', 'false'])],
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = "Row {$rowNumber}: {$message}";
                }

                continue;
            }

            $sku = $validator->validated()['sku'] ?? null;
            if ($sku && in_array(mb_strtolower($sku), $seenSkus, true)) {
                $errors[] = "Row {$rowNumber}: The SKU appears more than once in this file.";

                continue;
            }
            if ($sku) {
                $seenSkus[] = mb_strtolower($sku);
            }

            $validatedRow = $validator->validated();
            $validatedRow['eligible_delivery_methods'] = collect(explode('|', (string) ($validatedRow['eligible_delivery_methods'] ?? 'seller')))->map(fn ($method) => trim($method))->filter(fn ($method) => in_array($method, ['seller', 'shipbubble'], true))->unique()->values()->all();
            foreach (['is_fragile', 'is_perishable'] as $flag) {
                $validatedRow[$flag] = in_array(Str::lower((string) ($validatedRow[$flag] ?? '0')), ['1', 'yes', 'true'], true);
            }
            $rows[] = $validatedRow;
        }
        fclose($handle);

        if ($errors !== []) {
            return back()->withErrors(['file' => implode(' ', array_slice($errors, 0, 12))]);
        }
        if ($rows === []) {
            return back()->withErrors(['file' => 'The uploaded template does not contain any listing rows.']);
        }

        DB::transaction(function () use ($rows, $sellerProfile): void {
            foreach ($rows as $row) {
                $isProduct = $row['type'] === 'product';
                $sellerProfile->listings()->create([
                    'type' => $row['type'],
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'category' => $row['category'],
                    'price' => $row['price'],
                    'currency' => 'NGN',
                    'sku' => $isProduct ? ($row['sku'] ?: null) : null,
                    'stock_quantity' => $isProduct ? $row['stock_quantity'] : null,
                    'duration_minutes' => $isProduct ? null : $row['duration_minutes'],
                    'service_location' => $isProduct ? null : $row['service_location'],
                    'availability_notes' => $isProduct ? null : ($row['availability_notes'] ?: null),
                    'weight_kg' => $isProduct ? ($row['weight_kg'] ?? null) : null,
                    'package_length_cm' => $isProduct ? ($row['package_length_cm'] ?? null) : null,
                    'package_width_cm' => $isProduct ? ($row['package_width_cm'] ?? null) : null,
                    'package_height_cm' => $isProduct ? ($row['package_height_cm'] ?? null) : null,
                    'shipping_category_id' => $isProduct ? ($row['shipping_category_id'] ?? null) : null,
                    'preparation_minutes' => $isProduct ? ($row['preparation_minutes'] ?? null) : null,
                    'eligible_delivery_methods' => $isProduct ? ($row['eligible_delivery_methods'] ?? ['seller']) : null,
                    'is_fragile' => $isProduct && ($row['is_fragile'] ?? false),
                    'is_perishable' => $isProduct && ($row['is_perishable'] ?? false),
                    'status' => MarketplaceListingStatus::PendingReview,
                    'submitted_at' => now(),
                ]);
            }
        });

        return redirect()->route('seller.listings.index')->with('status', count($rows).' listings imported and sent for review. Add listing photos from Your listings after review.');
    }

    public function store(MarketplaceListingRequest $request, ListingImageStorage $imageStorage): RedirectResponse
    {
        $sellerProfile = $request->user()->sellerProfile()->firstOrFail();
        $imagePaths = $this->storeListingImages($request, $imageStorage);

        try {
            DB::transaction(function () use ($request, $sellerProfile, $imagePaths): void {
                $listing = $sellerProfile->listings()->create([
                    ...$this->listingAttributes($request),
                    'currency' => 'NGN',
                    'image_path' => $imagePaths[0] ?? null,
                    'image_gallery' => array_slice($imagePaths, 1),
                    'status' => $request->boolean('submit_for_review')
                        ? MarketplaceListingStatus::PendingReview
                        : MarketplaceListingStatus::Draft,
                    'submitted_at' => $request->boolean('submit_for_review') ? now() : null,
                ]);
                $listing->occasions()->sync($request->validated('occasions', []));
            });
        } catch (Throwable $exception) {
            $imageStorage->delete($imagePaths);

            throw $exception;
        }

        return redirect()->route('seller.listings.index')
            ->with('status', $request->boolean('submit_for_review')
                ? 'Your listing has been sent for review.'
                : 'Your draft has been saved.');
    }

    public function edit(MarketplaceListing $listing): View
    {
        Gate::authorize('update', $listing);

        return $this->formView($listing);
    }

    public function update(MarketplaceListingRequest $request, MarketplaceListing $listing, ListingImageStorage $imageStorage): RedirectResponse
    {
        $listing->loadMissing(['categoryRecord:id,name,slug', 'occasions:id,name']);
        $previousSubmission = $listing->previous_submission;
        if ($previousSubmission === null && in_array($listing->status, [MarketplaceListingStatus::Published, MarketplaceListingStatus::Rejected], true)) {
            $previousSubmission = app(ListingSubmissionSnapshot::class)->capture($listing);
        }

        $previousImagePaths = collect([$listing->image_path, ...($listing->image_gallery ?? [])])->filter()->all();
        $newImagePaths = $this->storeListingImages($request, $imageStorage);

        try {
            DB::transaction(function () use ($request, $listing, $newImagePaths, $previousSubmission): void {
                $listing->update([
                    ...$this->listingAttributes($request),
                    'image_path' => $newImagePaths[0] ?? $listing->image_path,
                    'image_gallery' => $newImagePaths ? array_slice($newImagePaths, 1) : $listing->image_gallery,
                    'status' => $request->boolean('submit_for_review')
                        ? MarketplaceListingStatus::PendingReview
                        : MarketplaceListingStatus::Draft,
                    'submitted_at' => $request->boolean('submit_for_review') ? now() : null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'review_notes' => $request->boolean('submit_for_review') ? null : $listing->review_notes,
                    'previous_submission' => $previousSubmission,
                ]);
                $listing->occasions()->sync($request->validated('occasions', []));
            });
        } catch (Throwable $exception) {
            $imageStorage->delete($newImagePaths);

            throw $exception;
        }

        if ($newImagePaths) {
            $imageStorage->delete($previousImagePaths);
        }

        return redirect()->route('seller.listings.index')
            ->with('status', $request->boolean('submit_for_review')
                ? 'Your listing has been sent for review.'
                : 'Your listing has been saved as a draft.');
    }

    public function destroy(MarketplaceListing $listing, ListingImageStorage $imageStorage): RedirectResponse
    {
        Gate::authorize('delete', $listing);
        $imagePaths = [$listing->image_path, ...($listing->image_gallery ?? [])];
        $listing->delete();

        $imageStorage->delete($imagePaths);

        return redirect()->route('seller.listings.index')->with('status', 'Your listing draft has been deleted.');
    }

    private function formView(?MarketplaceListing $listing = null): View
    {
        $shippingCategories = [];
        if (config('logistics.enabled') && config('logistics.shipbubble.api_key')) {
            try { $shippingCategories = Cache::remember('shipbubble.package-categories', now()->addDay(), fn () => app(\App\Contracts\LogisticsProvider::class)->packageCategories()); }
            catch (\Throwable $exception) { report($exception); }
        }
        $selectedType = old('type', $listing?->type->value ?? 'product');
        $values = [
            'type' => $selectedType,
            'title' => old('title', $listing?->title ?? ''),
            'description' => old('description', $listing?->description ?? ''),
            'category' => old('category', $listing?->category ?? ''),
            'price' => old('price', $listing?->price ?? ''),
            'sku' => old('sku', $listing?->sku ?? ''),
            'stock_quantity' => old('stock_quantity', $listing?->stock_quantity ?? 1),
            'duration_minutes' => old('duration_minutes', $listing?->duration_minutes ?? 60),
            'service_location' => old('service_location', $listing?->service_location ?? ''),
            'availability_notes' => old('availability_notes', $listing?->availability_notes ?? ''),
            'weight_kg' => old('weight_kg', $listing?->weight_kg ?? ''),
            'package_length_cm' => old('package_length_cm', $listing?->package_length_cm ?? ''),
            'package_width_cm' => old('package_width_cm', $listing?->package_width_cm ?? ''),
            'package_height_cm' => old('package_height_cm', $listing?->package_height_cm ?? ''),
            'is_fragile' => (bool) old('is_fragile', $listing?->is_fragile ?? false),
            'is_perishable' => (bool) old('is_perishable', $listing?->is_perishable ?? false),
            'shipping_category_id' => old('shipping_category_id', $listing?->shipping_category_id ?? ''),
            'preparation_minutes' => old('preparation_minutes', $listing?->preparation_minutes ?? 0),
            'eligible_delivery_methods' => old('eligible_delivery_methods', $listing?->eligible_delivery_methods ?? ['seller']),
        ];

        return view('seller.listings.index', [
            'page' => [
                'mode' => 'form',
                'isEdit' => $listing !== null,
                'formAction' => $listing
                    ? route('seller.listings.update', $listing)
                    : route('seller.listings.store'),
                'formMethod' => $listing ? 'PUT' : 'POST',
                'listing' => $listing ? [
                    'status' => $listing->status->value,
                    'imageUrl' => $listing->imageUrl(),
                    'imageUrls' => $listing->imageUrls(),
                ] : null,
                'values' => $values,
                'shippingCategories' => $shippingCategories,
                'categories' => MarketplaceCategory::query()
                    ->where('is_active', true)
                    ->whereIn('category_type', ['product', 'service', 'both'])
                    ->orderBy('is_seasonal')
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(['name', 'slug', 'is_seasonal', 'category_type'])
                    ->map(fn (MarketplaceCategory $category): array => [
                        'value' => $category->slug,
                        'label' => $category->name,
                        'categoryType' => $category->category_type,
                        'isSeasonal' => $category->is_seasonal,
                    ])->all(),
                'occasions' => MarketplaceOccasion::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(['id', 'name', 'icon'])
                    ->map(fn (MarketplaceOccasion $occasion): array => [
                        'id' => $occasion->id,
                        'name' => $occasion->name,
                        'icon' => $occasion->icon,
                    ])->all(),
                'selectedOccasionIds' => old('occasions', $listing?->occasions()->where('is_active', true)->pluck('marketplace_occasions.id')->all() ?? []),
                'errors' => session('errors')?->getBag('default')->toArray() ?? [],
                'csrfToken' => csrf_token(),
                'indexUrl' => route('seller.listings.index'),
                'listingIndexUrl' => route('seller.listings.index'),
                'ordersUrl' => route('seller.orders.index'),
                'payoutUrl' => route('seller.payouts.index'),
                'applicationUrl' => route('seller.application.create'),
                'isSellerApproved' => true,
                'dashboardUrl' => route('seller.dashboard'),
                'customerOrdersUrl' => route('customer.dashboard').'#orders',
                'homeUrl' => route('home'),
                'logoutUrl' => route('logout'),
                'logoUrl' => asset('images/giftmi-wordmark.svg'),
                'statusMessage' => session('status'),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function listingAttributes(MarketplaceListingRequest $request): array
    {
        $attributes = $request->safe()->only([
            'type', 'title', 'description', 'category', 'price', 'sku',
            'stock_quantity', 'duration_minutes', 'service_location', 'availability_notes',
            'weight_kg', 'package_length_cm', 'package_width_cm', 'package_height_cm', 'is_fragile',
            'is_perishable', 'shipping_category_id', 'preparation_minutes', 'eligible_delivery_methods',
        ]);
        $isProduct = $request->validated('type') === 'product';

        return [
            ...$attributes,
            'sku' => $isProduct ? ($attributes['sku'] ?? null) : null,
            'stock_quantity' => $isProduct ? ($attributes['stock_quantity'] ?? null) : null,
            'duration_minutes' => $isProduct ? null : ($attributes['duration_minutes'] ?? null),
            'service_location' => $isProduct ? null : ($attributes['service_location'] ?? null),
            'availability_notes' => $isProduct ? null : ($attributes['availability_notes'] ?? null),
            'weight_kg' => $isProduct ? ($attributes['weight_kg'] ?? null) : null,
            'package_length_cm' => $isProduct ? ($attributes['package_length_cm'] ?? null) : null,
            'package_width_cm' => $isProduct ? ($attributes['package_width_cm'] ?? null) : null,
            'package_height_cm' => $isProduct ? ($attributes['package_height_cm'] ?? null) : null,
            'is_fragile' => $isProduct && ($attributes['is_fragile'] ?? false),
            'is_perishable' => $isProduct && ($attributes['is_perishable'] ?? false),
            'shipping_category_id' => $isProduct ? ($attributes['shipping_category_id'] ?? null) : null,
            'preparation_minutes' => $isProduct ? ($attributes['preparation_minutes'] ?? 0) : null,
            'eligible_delivery_methods' => $isProduct ? ($attributes['eligible_delivery_methods'] ?? ['seller']) : null,
        ];
    }

    /** @return array<int, string> */
    private function storeListingImages(MarketplaceListingRequest $request, ListingImageStorage $imageStorage): array
    {
        $uploads = $request->file('images', []);
        $uploads = is_array($uploads) ? $uploads : ($uploads ? [$uploads] : []);
        $storedPaths = $imageStorage->storeMany($uploads);

        if ($storedPaths->contains(false)) {
            $imageStorage->delete($storedPaths->filter(fn ($path): bool => is_string($path))->all());

            throw ValidationException::withMessages([
                'images' => 'Giftmi could not save one or more listing photos. Please try again. If this continues, contact Giftmi support.',
            ]);
        }

        return $storedPaths->all();
    }
}
