<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('seller_profiles', 'public_slug')) {
            Schema::table('seller_profiles', function (Blueprint $table): void {
                $table->string('public_slug')->nullable()->unique();
            });
        }

        DB::table('seller_profiles')->whereNull('public_slug')->orderBy('id')->chunkById(100, function ($profiles): void {
            foreach ($profiles as $profile) {
                $base = Str::slug($profile->business_name) ?: 'seller';
                DB::table('seller_profiles')->where('id', $profile->id)->update([
                    'public_slug' => $base.'-'.$profile->id,
                ]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('seller_profiles', 'public_slug')) {
            Schema::table('seller_profiles', function (Blueprint $table): void {
                $table->dropUnique(['public_slug']);
                $table->dropColumn('public_slug');
            });
        }
    }
};
