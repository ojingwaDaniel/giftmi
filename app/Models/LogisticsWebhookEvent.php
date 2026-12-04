<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['provider', 'event_hash', 'provider_shipment_id', 'status', 'processing_status', 'safe_payload', 'processed_at', 'failure_reason'])]
class LogisticsWebhookEvent extends Model
{
    protected function casts(): array { return ['safe_payload' => 'array', 'processed_at' => 'datetime']; }
}
