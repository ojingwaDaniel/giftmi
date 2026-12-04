<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['logistics_shipment_id', 'from_status', 'to_status', 'source', 'provider_event_id', 'occurred_at'])]
class LogisticsShipmentStatusHistory extends Model
{
    protected function casts(): array { return ['occurred_at' => 'datetime']; }
    public function shipment(): BelongsTo { return $this->belongsTo(LogisticsShipment::class, 'logistics_shipment_id'); }
}
