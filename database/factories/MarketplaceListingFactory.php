<?php

namespace Database\Factories;

use App\MarketplaceListingStatus;
use App\MarketplaceListingType;
use App\Models\MarketplaceListing;
use App\Models\SellerProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketplaceListing>
 */
class MarketplaceListingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'seller_profile_id' => SellerProfile::factory(),
            'type' => MarketplaceListingType::Product,
            'title' => fake()->words(3, true),
            'description' => fake()->paragraphs(2, true),
            'category' => fake()->word(),
            'price' => fake()->randomFloat(2, 1000, 500000),
            'currency' => 'NGN',
            'sku' => fake()->unique()->bothify('MV-#####'),
            'stock_quantity' => fake()->numberBetween(1, 100),
            'status' => MarketplaceListingStatus::Draft,
        ];
    }

    public function service(): static
    {
        return $this->state(fn (): array => [
            'type' => MarketplaceListingType::Service,
            'stock_quantity' => null,
            'duration_minutes' => 90,
            'service_location' => fake()->city(),
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => MarketplaceListingStatus::Published,
            'reviewed_at' => now(),
        ]);
    }
}
