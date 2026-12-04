<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'order_number', 'status', 'payment_status', 'currency', 'subtotal', 'shipping_total', 'rush_delivery_fee', 'requested_delivery_date', 'total', 'placed_at', 'service_fee', 'commission_total', 'delivery_margin_total', 'delivery_zone_id', 'delivery_zone_name', 'delivery_address', 'delivery_address_line_2', 'delivery_city', 'delivery_state', 'delivery_postal_code', 'delivery_country', 'payment_provider', 'payment_reference', 'payment_transaction_id', 'payment_authorization_url', 'recipient_name', 'recipient_phone', 'recipient_email', 'delivery_instructions', 'gift_message', 'is_anonymous_gift', 'logistics_total', 'logistics_markup_total'])]

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'shipping_total' => 'decimal:2',
            'rush_delivery_fee' => 'decimal:2',
            'requested_delivery_date' => 'date',
            'total' => 'decimal:2',
            'service_fee' => 'decimal:2',
            'commission_total' => 'decimal:2',
            'delivery_margin_total' => 'decimal:2',
            'placed_at' => 'datetime',
            'is_anonymous_gift' => 'boolean',
            'logistics_total' => 'decimal:2',
            'logistics_markup_total' => 'decimal:2',
            'recipient_name' => 'encrypted',
            'recipient_phone' => 'encrypted',
            'recipient_email' => 'encrypted',
            'delivery_instructions' => 'encrypted',
            'gift_message' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function sellerOrders(): HasMany
    {
        return $this->hasMany(SellerOrder::class);
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }
}
