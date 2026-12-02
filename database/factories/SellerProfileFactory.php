<?php

namespace Database\Factories;

use App\Models\SellerProfile;
use App\Models\User;
use App\SellerApplicationStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SellerProfile>
 */
class SellerProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'business_name' => fake()->company(),
            'business_description' => fake()->paragraph(),
            'business_category' => fake()->word(),
            'business_type' => 'both',
            'business_address' => fake()->address(),
            'business_phone' => '+2348012345678',
            'status' => SellerApplicationStatus::Approved,
            'reviewed_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => SellerApplicationStatus::Pending,
            'reviewed_at' => null,
        ]);
    }
}
