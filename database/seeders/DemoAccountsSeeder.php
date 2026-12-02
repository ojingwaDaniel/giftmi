<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\SellerProfile;
use App\Models\User;
use App\SellerApplicationStatus;
use Illuminate\Database\Seeder;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@merrivanta.test'],
            ['name' => 'Merrivanta Admin', 'password' => 'MerrivantaAdmin#2026'],
        );
        $adminRole = Role::query()->where('name', 'administrator')->firstOrFail();
        $customerRole = Role::query()->where('name', 'customer')->firstOrFail();
        $sellerRole = Role::query()->where('name', 'seller')->firstOrFail();
        $admin->roles()->syncWithoutDetaching([$adminRole->id]);

        $seller = User::query()->updateOrCreate(
            ['email' => 'seller@merrivanta.test'],
            ['name' => 'Amara Okafor', 'password' => 'MerrivantaSeller#2026'],
        );
        $seller->roles()->syncWithoutDetaching([
            $customerRole->id,
            $sellerRole->id,
        ]);

        SellerProfile::query()->updateOrCreate(
            ['user_id' => $seller->id],
            [
                'business_name' => 'The Thoughtful Edit',
                'business_description' => 'Curated gift boxes and intimate creative experiences, made with care in Lagos.',
                'business_category' => 'gift-boxes',
                'business_type' => 'both',
                'business_address' => 'Victoria Island, Lagos, Nigeria',
                'business_phone' => '+234 800 000 0026',
                'status' => SellerApplicationStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_notes' => 'Local demo seller account.',
            ],
        );
    }
}
