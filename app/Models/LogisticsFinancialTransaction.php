<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'seller_order_id', 'logistics_shipment_id', 'transaction_type', 'amount', 'currency', 'reference', 'status', 'metadata'])]
class LogisticsFinancialTransaction extends Model
{
    protected function casts(): array { return ['amount' => 'decimal:2', 'metadata' => 'array']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function sellerOrder(): BelongsTo { return $this->belongsTo(SellerOrder::class); }
    public function shipment(): BelongsTo { return $this->belongsTo(LogisticsShipment::class, 'logistics_shipment_id'); }
}
