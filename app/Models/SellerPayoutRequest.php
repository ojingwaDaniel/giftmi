<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerPayoutRequest extends Model
{
    protected $fillable = ['seller_profile_id', 'amount', 'currency', 'status', 'paystack_transfer_code', 'paystack_reference', 'admin_note', 'requested_at', 'processed_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'requested_at' => 'datetime', 'processed_at' => 'datetime'];
    }

    public function sellerProfile(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function sellerOrders(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SellerOrder::class, 'payout_request_id');
    }
}
