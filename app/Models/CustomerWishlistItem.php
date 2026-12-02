<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['customer_wishlist_id', 'marketplace_listing_id'])]

class CustomerWishlistItem extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerWishlistItemFactory> */
    use HasFactory;

    public function wishlist(): BelongsTo
    {
        return $this->belongsTo(CustomerWishlist::class, 'customer_wishlist_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(MarketplaceListing::class, 'marketplace_listing_id');
    }
}
