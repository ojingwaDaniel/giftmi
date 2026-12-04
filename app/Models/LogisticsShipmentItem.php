<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['logistics_shipment_id', 'order_item_id', 'quantity', 'item_snapshot'])]
class LogisticsShipmentItem extends Model
{
    protected function casts(): array { return ['item_snapshot' => 'array']; }
    public function shipment(): BelongsTo { return $this->belongsTo(LogisticsShipment::class, 'logistics_shipment_id'); }
    public function orderItem(): BelongsTo { return $this->belongsTo(OrderItem::class); }
}
