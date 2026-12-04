<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['uuid', 'customer_id', 'seller_profile_id', 'pickup_address_id', 'provider', 'request_token', 'courier_id', 'service_code', 'courier_name', 'service_type', 'amount', 'provider_wallet_amount', 'markup_amount', 'currency', 'pickup_eta', 'delivery_eta', 'pickup_eta_at', 'delivery_eta_at', 'expires_at', 'checkout_expires_at', 'address_snapshot', 'provider_data'])]
class LogisticsQuote extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2', 'provider_wallet_amount' => 'decimal:2', 'markup_amount' => 'decimal:2',
            'pickup_eta_at' => 'datetime', 'delivery_eta_at' => 'datetime', 'expires_at' => 'datetime', 'checkout_expires_at' => 'datetime',
            'address_snapshot' => 'encrypted:array', 'provider_data' => 'array',
        ];
    }

    public function sellerProfile(): BelongsTo { return $this->belongsTo(SellerProfile::class); }
    public function pickupAddress(): BelongsTo { return $this->belongsTo(SellerPickupAddress::class); }
    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function shipment(): HasOne { return $this->hasOne(LogisticsShipment::class); }
}
