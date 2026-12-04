<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['seller_profile_id', 'label', 'contact_name', 'business_name', 'phone', 'email', 'street_address', 'city', 'state', 'country', 'postal_code', 'landmark', 'operating_hours', 'pickup_instructions', 'provider_address_code', 'provider_validated_at', 'is_default'])]
class SellerPickupAddress extends Model
{
    protected function casts(): array
    {
        return [
            'email' => 'encrypted', 'phone' => 'encrypted', 'street_address' => 'encrypted',
            'postal_code' => 'encrypted', 'landmark' => 'encrypted', 'pickup_instructions' => 'encrypted',
            'operating_hours' => 'encrypted:array', 'provider_validated_at' => 'datetime', 'is_default' => 'boolean',
        ];
    }

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(LogisticsQuote::class, 'pickup_address_id');
    }
}
