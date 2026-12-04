<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['order_id', 'seller_profile_id', 'item_subtotal', 'commission_amount', 'delivery_amount', 'seller_amount', 'status', 'delivery_due_at', 'delivered_at', 'customer_confirmed_at', 'payout_status', 'payout_eligible_at', 'payout_reference', 'payout_request_id', 'delivery_method', 'seller_ready_at'])]
class SellerOrder extends Model
{
    protected function casts(): array
    {
        return [
            'item_subtotal' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'delivery_amount' => 'decimal:2',
            'seller_amount' => 'decimal:2',
            'delivery_due_at' => 'datetime',
            'delivered_at' => 'datetime',
            'customer_confirmed_at' => 'datetime',
            'seller_viewed_at' => 'datetime',
            'payout_eligible_at' => 'datetime',
            'seller_ready_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payoutRequest(): BelongsTo
    {
        return $this->belongsTo(SellerPayoutRequest::class);
    }

    public function logisticsShipment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(LogisticsShipment::class);
    }
}
