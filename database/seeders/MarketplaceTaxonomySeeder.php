<?php

namespace Database\Seeders;

use App\Models\MarketplaceCategory;
use App\Models\MarketplaceOccasion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MarketplaceTaxonomySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Gift boxes & hampers', 'slug' => 'gift-boxes', 'category_type' => 'both'],
            ['name' => 'Flowers & plants', 'slug' => 'flowers-plants', 'category_type' => 'both'],
            ['name' => 'Food & drinks', 'slug' => 'food-drinks', 'category_type' => 'both'],
            ['name' => 'Jewellery & accessories', 'slug' => 'jewellery-accessories', 'category_type' => 'both'],
            ['name' => 'Fashion & beauty', 'slug' => 'fashion-beauty', 'category_type' => 'both'],
            ['name' => 'Home & lifestyle', 'slug' => 'home-lifestyle', 'category_type' => 'both'],
            ['name' => 'Experiences & events', 'slug' => 'experiences-events', 'category_type' => 'both'],
            ['name' => 'Wellness & self-care', 'slug' => 'wellness-self-care', 'category_type' => 'both'],
            ['name' => 'Personalised gifts', 'slug' => 'personalised-gifts', 'category_type' => 'both'],
            ['name' => 'Other', 'slug' => 'other', 'category_type' => 'both'],
        ];

        foreach ($categories as $sortOrder => $attributes) {
            MarketplaceCategory::query()->firstOrCreate(
                ['slug' => $attributes['slug']],
                [...$attributes, 'sort_order' => $sortOrder],
            );
        }

        $occasions = [
            ['name' => 'Birthdays', 'note' => 'Make their day', 'icon' => '🎂', 'image_path' => 'marketplace/occasions/occasion-birthday.jpg'],
            ['name' => 'Weddings', 'note' => 'For the happy pair', 'icon' => '💍', 'image_path' => 'marketplace/occasions/occasion-wedding.jpg'],
            ['name' => 'Anniversaries', 'note' => 'Celebrate your story', 'icon' => '💌', 'image_path' => 'marketplace/occasions/occasion-wedding.jpg'],
            ['name' => 'Just because', 'note' => 'No reason needed', 'icon' => '🌿', 'image_path' => 'marketplace/occasions/occasion-personal.jpg'],
            ['name' => 'Graduations', 'note' => 'Here’s to what’s next', 'icon' => '🎓', 'image_path' => 'marketplace/occasions/occasion-graduation.jpg'],
        ];

        foreach ($occasions as $sortOrder => $attributes) {
            $occasion = MarketplaceOccasion::query()->firstOrCreate(
                ['slug' => Str::slug($attributes['name'])],
                [...$attributes, 'sort_order' => $sortOrder, 'is_active' => true],
            );

            if (! $occasion->image_path) {
                $occasion->update(['image_path' => $attributes['image_path']]);
            }
        }
    }
}
