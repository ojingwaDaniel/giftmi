<?php

namespace App\Models;

use Database\Factories\MarketplaceOccasionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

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

    public function getImageUrlAttribute(): string
    {
        $imageName = basename((string) $this->image_path);
        $occasionName = str($this->name)->lower()->value();
        $replacementImage = match ($occasionName) {
            'wedding', 'weddings' => 'occasion-wedding-giftmi.png',
            'anniversary', 'anniversaries' => 'occasion-anniversary-giftmi.png',
            default => null,
        };
        $usesLegacyDefault = in_array($imageName, ['occasion-wedding.jpg', 'occasion-anniversary.jpg'], true);

        if ($replacementImage && $usesLegacyDefault) {
            return '/images/'.$replacementImage;
        }

        if ($this->image_path && Storage::disk('public')->exists($this->image_path)) {
            return '/storage/'.ltrim($this->image_path, '/');
        }

        return '/images/'.match ($imageName) {
            'occasion-birthday.jpg' => 'occasion-birthday.jpg',
            'occasion-wedding.jpg' => 'occasion-wedding.jpg',
            'occasion-graduation.jpg' => 'occasion-graduation.jpg',
            'occasion-personal.jpg' => 'giftmi-personal-gift.jpg',
            default => 'giftmi-personal-gift.jpg',
        };
    }
}
