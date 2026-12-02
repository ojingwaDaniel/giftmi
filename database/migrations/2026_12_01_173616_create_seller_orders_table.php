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
        Schema::create('seller_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_profile_id')->constrained()->cascadeOnDelete();
            $table->decimal('item_subtotal', 12, 2)->default(0);
            $table->decimal('commission_amount', 12, 2)->default(0);
            $table->decimal('delivery_amount', 12, 2)->default(0);
            $table->decimal('seller_amount', 12, 2)->default(0);
            $table->string('status', 32)->default('processing')->index();
            $table->timestamp('delivery_due_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->string('payout_status', 24)->default('held')->index();
            $table->timestamp('payout_eligible_at')->nullable();
            $table->string('payout_reference', 100)->nullable();
            $table->unique(['order_id', 'seller_profile_id'], 'seller_orders_order_seller_unique');
            $table->index(['seller_profile_id', 'status', 'created_at']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seller_orders');
    }
};
