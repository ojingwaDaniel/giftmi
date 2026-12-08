<?php

namespace App\Models;

use App\SellerApplicationStatus;
use Database\Factories\SellerProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

#[Fillable([
    'user_id', 'business_name', 'public_slug', 'business_description', 'business_category', 'business_type',
    'business_address', 'business_city', 'business_state', 'business_phone', 'business_registration_number', 'business_logo_path', 'payout_bank_code', 'payout_bank_name', 'payout_account_name', 'payout_account_number', 'payout_details_verified_at', 'payout_recipient_code',
    'business_banner_path', 'status', 'reviewed_by', 'reviewed_at', 'review_notes',
    'pending_profile_changes', 'profile_update_status', 'profile_update_submitted_at',
    'profile_update_reviewed_at', 'profile_update_reviewed_by', 'profile_update_notes',
])]
class SellerProfile extends Model
{
    /** @use HasFactory<SellerProfileFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (self $profile): void {
            if (! $profile->public_slug) {
                $profile->forceFill([
                    'public_slug' => (Str::slug($profile->business_name) ?: 'seller').'-'.$profile->getKey(),
                ])->saveQuietly();
            }
        });

        static::saving(function (self $profile): void {
            if ($profile->exists && ($profile->isDirty('business_name') || ! $profile->public_slug)) {
                $profile->public_slug = (Str::slug($profile->business_name) ?: 'seller').'-'.$profile->getKey();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_slug';
    }

    public function getRouteKey(): mixed
    {
        // Some listing queries intentionally load only id and business_name.
        // Keep those projections usable while still generating the canonical slug URL.
        return $this->public_slug
            ?: ((Str::slug($this->business_name ?? '') ?: 'seller').'-'.$this->getKey());
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        $field ??= $this->getRouteKeyName();
        $profile = $this->resolveRouteBindingQuery($this, $value, $field)->first();

        // Keep previously shared /makers/{id} links working.
        if (! $profile && $field === 'public_slug' && ctype_digit((string) $value)) {
            $profile = $this->resolveRouteBindingQuery($this, $value, 'id')->first();
        }

        return $profile;
    }

    protected function casts(): array
    {
        return [
            'status' => SellerApplicationStatus::class,
            'reviewed_at' => 'datetime',
            'payout_account_number' => 'encrypted',
            'payout_details_verified_at' => 'datetime',
            'pending_profile_changes' => 'array',
            'profile_update_submitted_at' => 'datetime',
            'profile_update_reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function businessCategory(): BelongsTo
    {
        return $this->belongsTo(MarketplaceCategory::class, 'business_category', 'slug');
    }

    public function verificationDocuments(): HasMany
    {
        return $this->hasMany(SellerVerificationDocument::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(MarketplaceListing::class);
    }

    public function pickupAddresses(): HasMany
    {
        return $this->hasMany(SellerPickupAddress::class);
    }

    public function sellerOrders(): HasMany
    {
        return $this->hasMany(SellerOrder::class);
    }

    public function payoutRequests(): HasMany
    {
        return $this->hasMany(SellerPayoutRequest::class);
    }

    public function followedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'seller_follows')->withTimestamps();
    }

    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(MarketplaceReview::class, MarketplaceListing::class);
    }
}
