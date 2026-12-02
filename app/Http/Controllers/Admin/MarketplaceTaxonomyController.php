<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceOccasion;
use App\Models\SellerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MarketplaceTaxonomyController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeManagement($request);

        return view('admin.marketplace-taxonomy.index', [
            'categories' => MarketplaceCategory::query()
                ->withCount('occasions')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'categories_page'),
            'occasions' => MarketplaceOccasion::query()
                ->with('categories:id,name')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'occasions_page'),
            'occasionCategories' => MarketplaceCategory::query()
                ->whereIn('category_type', ['product', 'service', 'both'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get(['id', 'name']),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category_type' => ['required', Rule::in(['seller', 'product', 'service', 'both'])],
            'is_seasonal' => ['sometimes', 'boolean'],
        ]);

        $baseSlug = Str::slug($validated['name']) ?: 'category';
        $slug = $baseSlug;
        $suffix = 2;

        while (MarketplaceCategory::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        MarketplaceCategory::query()->create([
            ...$validated,
            'slug' => $slug,
            'is_seasonal' => $request->boolean('is_seasonal'),
            'is_active' => true,
            'sort_order' => (MarketplaceCategory::query()->max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('status', 'Category added to the marketplace.');
    }

    public function storeOccasion(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:160'],
            'icon' => ['nullable', 'string', 'max:8'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=500,min_height=500,max_width=5000,max_height=5000'],
            'marketplace_category_ids' => ['nullable', 'array'],
            'marketplace_category_ids.*' => ['integer', 'distinct', Rule::exists('marketplace_categories', 'id')->where(fn ($query) => $query->whereIn('category_type', ['product', 'service', 'both']))],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $baseSlug = Str::slug($validated['name']) ?: 'occasion';
        $slug = $baseSlug;
        $suffix = 2;

        while (MarketplaceOccasion::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        $categoryIds = $validated['marketplace_category_ids'] ?? [];
        unset($validated['marketplace_category_ids']);
        $imagePath = $request->file('image')?->store('marketplace/occasion-uploads', 'public');
        unset($validated['image']);

        if ($imagePath) {
            $validated['image_path'] = $imagePath;
        }

        DB::transaction(function () use ($validated, $slug, $categoryIds): void {
            $occasion = MarketplaceOccasion::query()->create([
                ...$validated,
                'slug' => $slug,
                'is_active' => true,
                'sort_order' => (MarketplaceOccasion::query()->max('sort_order') ?? 0) + 1,
            ]);
            $occasion->categories()->sync($categoryIds);
        });

        return back()->with('status', 'Occasion added to the marketplace.');
    }

    public function updateCategory(Request $request, MarketplaceCategory $marketplaceCategory): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category_type' => ['required', Rule::in(['seller', 'product', 'service', 'both'])],
            'is_seasonal' => ['sometimes', 'boolean'],
        ]);
        $marketplaceCategory->update([
            ...$validated,
            'is_seasonal' => $request->boolean('is_seasonal'),
        ]);

        return back()->with('status', 'Category details updated.');
    }

    public function destroyCategory(Request $request, MarketplaceCategory $marketplaceCategory): RedirectResponse
    {
        $this->authorizeManagement($request);
        $hasListings = MarketplaceListing::query()->where('category', $marketplaceCategory->slug)->exists();
        $hasSellerProfiles = SellerProfile::query()->where('business_category', $marketplaceCategory->slug)->exists();

        if ($hasListings || $hasSellerProfiles) {
            return back()->withErrors(['category' => 'This category is in use by a seller or listing. Hide it, or move those records to another category before deleting it.']);
        }

        DB::transaction(function () use ($marketplaceCategory): void {
            $marketplaceCategory->occasions()->detach();
            $marketplaceCategory->delete();
        });

        return back()->with('status', 'Category deleted. Its occasions remain and keep any other category links.');
    }

    public function updateOccasion(Request $request, MarketplaceOccasion $marketplaceOccasion): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:160'],
            'icon' => ['nullable', 'string', 'max:8'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=500,min_height=500,max_width=5000,max_height=5000'],
            'marketplace_category_ids' => ['nullable', 'array'],
            'marketplace_category_ids.*' => ['integer', 'distinct', Rule::exists('marketplace_categories', 'id')->where(fn ($query) => $query->whereIn('category_type', ['product', 'service', 'both']))],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if ($marketplaceOccasion->name !== $validated['name']) {
            $baseSlug = Str::slug($validated['name']) ?: 'occasion';
            $slug = $baseSlug;
            $suffix = 2;
            while (MarketplaceOccasion::query()->where('slug', $slug)->where('id', '!=', $marketplaceOccasion->id)->exists()) {
                $slug = $baseSlug.'-'.$suffix;
                $suffix++;
            }
            $validated['slug'] = $slug;
        }
        $categoryIds = $validated['marketplace_category_ids'] ?? [];
        unset($validated['marketplace_category_ids']);
        unset($validated['image']);
        $newImagePath = $request->file('image')?->store('marketplace/occasion-uploads', 'public');
        $previousImagePath = $marketplaceOccasion->image_path;

        if ($newImagePath) {
            $validated['image_path'] = $newImagePath;
        }

        DB::transaction(function () use ($marketplaceOccasion, $validated, $categoryIds): void {
            $marketplaceOccasion->update($validated);
            $marketplaceOccasion->categories()->sync($categoryIds);
        });

        if ($newImagePath && $previousImagePath && str_starts_with($previousImagePath, 'marketplace/occasion-uploads/')) {
            Storage::disk('public')->delete($previousImagePath);
        }

        return back()->with('status', 'Occasion details updated.');
    }

    public function destroyOccasion(Request $request, MarketplaceOccasion $marketplaceOccasion): RedirectResponse
    {
        $this->authorizeManagement($request);
        $imagePath = $marketplaceOccasion->image_path;

        DB::transaction(function () use ($marketplaceOccasion): void {
            $marketplaceOccasion->listings()->detach();
            $marketplaceOccasion->delete();
        });

        if ($imagePath && str_starts_with($imagePath, 'marketplace/occasion-uploads/')) {
            Storage::disk('public')->delete($imagePath);
        }

        return back()->with('status', 'Occasion deleted.');
    }

    public function toggleCategory(Request $request, MarketplaceCategory $marketplaceCategory): RedirectResponse
    {
        $this->authorizeManagement($request);
        $marketplaceCategory->update(['is_active' => ! $marketplaceCategory->is_active]);

        return back()->with('status', $marketplaceCategory->is_active
            ? 'Category is visible to sellers and shoppers.'
            : 'Category has been hidden from new listings.');
    }

    public function toggleOccasion(Request $request, MarketplaceOccasion $marketplaceOccasion): RedirectResponse
    {
        $this->authorizeManagement($request);
        $marketplaceOccasion->update(['is_active' => ! $marketplaceOccasion->is_active]);

        return back()->with('status', $marketplaceOccasion->is_active
            ? 'Occasion is visible on the marketplace.'
            : 'Occasion has been hidden from the marketplace.');
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('manage_marketplace'), 403);
    }
}
