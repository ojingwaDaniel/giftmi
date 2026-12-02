<?php

namespace App\Models;

use Database\Factories\MarketplaceOccasionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'slug', 'note', 'icon', 'image_path', 'starts_at', 'ends_at', 'is_active', 'sort_order'])]

class MarketplaceOccasion extends Model
{
    /** @use HasFactory<MarketplaceOccasionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(MarketplaceCategory::class, 'marketplace_category_occasion');
    }

    public function listings(): BelongsToMany
    {
        return $this->belongsToMany(MarketplaceListing::class, 'marketplace_listing_occasion');
    }
}
