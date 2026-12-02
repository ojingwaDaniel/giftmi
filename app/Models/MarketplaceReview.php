<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketplaceReview extends Model
{
    protected $fillable = ['user_id', 'marketplace_listing_id', 'order_item_id', 'rating', 'title', 'body', 'is_visible'];

    public function listing(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(MarketplaceListing::class, 'marketplace_listing_id'); }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(User::class); }

    public function orderItem(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(OrderItem::class); }
}
