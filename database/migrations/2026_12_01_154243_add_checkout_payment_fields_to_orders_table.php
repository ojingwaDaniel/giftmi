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
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('service_fee', 12, 2)->default(0);
            $table->decimal('commission_total', 12, 2)->default(0);
            $table->decimal('delivery_margin_total', 12, 2)->default(0);
            $table->foreignId('delivery_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('delivery_zone_name', 120)->nullable();
            $table->string('delivery_address', 180)->nullable();
            $table->string('delivery_address_line_2', 180)->nullable();
            $table->string('delivery_city', 100)->nullable();
            $table->string('delivery_state', 100)->nullable();
            $table->string('delivery_postal_code', 20)->nullable();
            $table->string('delivery_country', 80)->nullable();
            $table->string('payment_provider', 32)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->unsignedBigInteger('payment_transaction_id')->nullable();
            $table->unique('payment_reference', 'orders_payment_reference_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique('orders_payment_reference_unique');
            $table->dropConstrainedForeignId('delivery_zone_id');
            $table->dropColumn([
                'service_fee', 'commission_total', 'delivery_margin_total', 'delivery_zone_name',
                'delivery_address', 'delivery_address_line_2', 'delivery_city', 'delivery_state',
                'delivery_postal_code', 'delivery_country', 'payment_provider', 'payment_reference',
                'payment_transaction_id',
            ]);
        });
    }
};
