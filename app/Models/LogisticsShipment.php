<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['seller_order_id', 'logistics_quote_id', 'provider', 'provider_shipment_id', 'status', 'courier_id', 'courier_name', 'tracking_number', 'tracking_url', 'shipping_label_url', 'shipping_cost', 'currency', 'pickup_snapshot', 'recipient_snapshot', 'provider_data', 'booking_started_at', 'booked_at', 'courier_delivered_at', 'last_provider_event_at', 'failure_reason'])]
class LogisticsShipment extends Model
{
    protected function casts(): array
    {
        return [
            'shipping_cost' => 'decimal:2',
            'pickup_snapshot' => 'encrypted:array',
            'recipient_snapshot' => 'encrypted:array',
            'provider_data' => 'array',
            'booking_started_at' => 'datetime', 'booked_at' => 'datetime',
            'courier_delivered_at' => 'datetime', 'last_provider_event_at' => 'datetime',
        ];
    }

    public function sellerOrder(): BelongsTo { return $this->belongsTo(SellerOrder::class); }
    public function quote(): BelongsTo { return $this->belongsTo(LogisticsQuote::class, 'logistics_quote_id'); }
    public function items(): HasMany { return $this->hasMany(LogisticsShipmentItem::class); }
    public function histories(): HasMany { return $this->hasMany(LogisticsShipmentStatusHistory::class); }
    public function financialTransactions(): HasMany { return $this->hasMany(LogisticsFinancialTransaction::class); }
}
