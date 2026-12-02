<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'customer' => 'Customer',
            'seller' => 'Seller',
            'administrator' => 'Administrator',
            'super_administrator' => 'Super Administrator',
        ];

        foreach ($roles as $name => $label) {
            Role::query()->firstOrCreate(['name' => $name], ['label' => $label]);
        }

        $permissions = [
            'manage_marketplace' => 'Manage marketplace',
            'review_sellers' => 'Review seller applications',
            'moderate_products' => 'Moderate product listings',
        ];

        foreach ($permissions as $name => $label) {
            Permission::query()->firstOrCreate(['name' => $name], ['label' => $label]);
        }

        Role::query()->where('name', 'super_administrator')->firstOrFail()
            ->permissions()->sync(Permission::query()->pluck('id'));

        Role::query()->where('name', 'administrator')->firstOrFail()
            ->permissions()->sync(Permission::query()->whereIn('name', [
                'manage_marketplace',
                'review_sellers',
                'moderate_products',
            ])->pluck('id'));
    }
}
