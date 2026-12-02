<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['key', 'value'])]

class MarketplacePricingSetting extends Model
{
    protected function casts(): array
    {
        return ['value' => 'decimal:4'];
    }
}
