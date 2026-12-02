<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductionAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('giftmi.admin.email');
        $password = config('giftmi.admin.password');

        if (! $email || ! $password) {
            throw new RuntimeException(
                'Administrator credentials are not configured.'
            );
        }

        DB::transaction(function () use ($email, $password) {

            $role = Role::query()
                ->where('name', 'administrator')
                ->firstOrFail();

            $admin = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => 'Giftmi Admin',
                    'password' => Hash::make($password),
                ]
            );

            if (
                ! $admin->wasRecentlyCreated &&
                ! $admin->roles()->where('roles.id', $role->id)->exists()
            ) {
                throw new RuntimeException(
                    'An existing non-admin account uses this email.'
                );
            }

            $admin->roles()->syncWithoutDetaching([
                $role->id,
            ]);
        });
    }
}
