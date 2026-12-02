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
        if (! Schema::hasTable('customer_cart_items')) {
            Schema::create('customer_cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_cart_id')->constrained()->cascadeOnDelete();
                $table->foreignId('marketplace_listing_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('quantity')->default(1);
                $table->timestamps();
            });
        }

        $uniqueIndex = 'cart_item_cart_listing_unique';
        $hasUniqueIndex = collect(Schema::getIndexes('customer_cart_items'))
            ->contains(fn (array $index): bool => $index['name'] === $uniqueIndex);

        if (! $hasUniqueIndex) {
            Schema::table('customer_cart_items', function (Blueprint $table) use ($uniqueIndex): void {
                $table->unique(['customer_cart_id', 'marketplace_listing_id'], $uniqueIndex);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_cart_items');
    }
};
