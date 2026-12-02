<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('marketplace_pricing_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique('marketplace_pricing_settings_key_unique');
            $table->decimal('value', 10, 4);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marketplace_pricing_settings');
    }
};
