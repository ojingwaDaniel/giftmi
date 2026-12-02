<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name', 'state', 'city', 'delivery_fee', 'is_active'])]

class DeliveryZone extends Model
{
    /** @use HasFactory<\Database\Factories\DeliveryZoneFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['delivery_fee' => 'decimal:2', 'is_active' => 'boolean'];
    }
}
