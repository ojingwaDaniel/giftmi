<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_profiles', function (Blueprint $table): void {
            $table->string('business_city', 100)->nullable()->after('business_address');
            $table->string('business_state', 100)->nullable()->after('business_city')->index();
        });
    }

    public function down(): void
    {
        Schema::table('seller_profiles', function (Blueprint $table): void {
            $table->dropIndex(['business_state']);
            $table->dropColumn(['business_city', 'business_state']);
        });
    }
};
