<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['customer_id', 'address_hash', 'provider', 'provider_address_code', 'address_snapshot', 'validated_at', 'expires_at'])]
class LogisticsValidatedAddress extends Model
{
    protected function casts(): array { return ['address_snapshot' => 'encrypted:array', 'validated_at' => 'datetime', 'expires_at' => 'datetime']; }
}
