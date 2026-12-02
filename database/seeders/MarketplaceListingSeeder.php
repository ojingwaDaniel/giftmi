<?php

namespace Database\Seeders;

use App\MarketplaceListingStatus;
use App\MarketplaceListingType;
use App\Models\SellerProfile;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MarketplaceListingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $sellerProfile = SellerProfile::query()
            ->where('status', 'approved')
            ->whereHas('user', fn ($query) => $query->where('email', 'seller@merrivanta.test'))
            ->first();

        if (! $sellerProfile || $sellerProfile->listings()->exists()) {
            return;
        }

        $sellerProfile->listings()->createMany([
            [
                'type' => MarketplaceListingType::Product,
                'title' => 'Demo · Thoughtful Gift Box',
                'description' => 'A local-only draft for previewing the seller listing workflow.',
                'category' => 'gift-boxes',
                'price' => 35000,
                'currency' => 'NGN',
                'stock_quantity' => 6,
                'status' => MarketplaceListingStatus::Draft,
            ],
            [
                'type' => MarketplaceListingType::Service,
                'title' => 'Demo · Private Floral Workshop',
                'description' => 'A local-only draft for previewing service listings.',
                'category' => 'experiences-events',
                'price' => 45000,
                'currency' => 'NGN',
                'duration_minutes' => 90,
                'service_location' => 'Lagos',
                'status' => MarketplaceListingStatus::Draft,
            ],
        ]);
    }
}
