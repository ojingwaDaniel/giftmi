<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MarketplacePricingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'product_commission_rate' => 8,
            'service_commission_rate' => 15,
            'customer_service_fee_rate' => 1.5,
            'delivery_platform_margin_rate' => 15,
        ] as $key => $value) {
            \App\Models\MarketplacePricingSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
