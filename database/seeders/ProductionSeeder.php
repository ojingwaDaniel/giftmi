<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            MarketplaceTaxonomySeeder::class,
            MarketplacePricingSeeder::class,
            ProductionAdminSeeder::class,
        ]);
    }
}
