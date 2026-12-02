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
        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique('delivery_zones_name_unique');
            $table->string('state', 100)->index();
            $table->string('city', 100)->nullable();
            $table->decimal('delivery_fee', 12, 2);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->unique(['state', 'city'], 'delivery_zones_destination_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_zones');
    }
};
