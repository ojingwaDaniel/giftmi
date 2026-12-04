<?php

namespace App\Models;

use App\MarketplaceListingStatus;
use App\MarketplaceListingType;
use App\Services\ListingImageStorage;
use Database\Factories\MarketplaceListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable([
    'seller_profile_id', 'type', 'title', 'description', 'category', 'price', 'currency',
    'image_path', 'sku', 'stock_quantity', 'duration_minutes', 'service_location',
    'availability_notes', 'status', 'submitted_at', 'reviewed_by', 'reviewed_at', 'review_notes',
    'image_gallery', 'previous_submission', 'weight_kg', 'package_length_cm', 'package_width_cm',
    'package_height_cm', 'is_fragile', 'is_perishable', 'shipping_category_id', 'preparation_minutes',
    'eligible_delivery_methods',
])]
class MarketplaceListing extends Model
{
    /** @use HasFactory<MarketplaceListingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => MarketplaceListingType::class,
            'status' => MarketplaceListingStatus::class,
            'price' => 'decimal:2',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'image_gallery' => 'array',
            'previous_submission' => 'array',
            'weight_kg' => 'decimal:3',
            'package_length_cm' => 'decimal:2',
            'package_width_cm' => 'decimal:2',
            'package_height_cm' => 'decimal:2',
            'is_fragile' => 'boolean',
            'is_perishable' => 'boolean',
            'eligible_delivery_methods' => 'array',
        ];
    }

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function occasions(): BelongsToMany
    {
        return $this->belongsToMany(MarketplaceOccasion::class, 'marketplace_listing_occasion');
    }

    public function categoryRecord(): BelongsTo
    {
        return $this->belongsTo(MarketplaceCategory::class, 'category', 'slug');
    }

    public function imageUrl(): ?string
    {
        return app(ListingImageStorage::class)->url($this->image_path);
    }

    public function imageUrls(): Collection
    {
        return app(ListingImageStorage::class)->urls([$this->image_path, ...($this->image_gallery ?? [])]);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(MarketplaceReview::class, 'marketplace_listing_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', MarketplaceListingStatus::Published->value);
    }
}
