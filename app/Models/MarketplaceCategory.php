<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'slug', 'category_type', 'is_seasonal', 'is_active', 'sort_order', 'commission_rate', 'delivery_surcharge'])]

class MarketplaceCategory extends Model
{
    /** @use HasFactory<\Database\Factories\MarketplaceCategoryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_seasonal' => 'boolean',
            'is_active' => 'boolean',
            'commission_rate' => 'decimal:2',
            'delivery_surcharge' => 'decimal:2',
        ];
    }

    public function occasions(): BelongsToMany
    {
        return $this->belongsToMany(MarketplaceOccasion::class, 'marketplace_category_occasion');
    }
}
