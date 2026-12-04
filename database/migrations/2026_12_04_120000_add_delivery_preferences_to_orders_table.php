<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->date('requested_delivery_date')->nullable()->after('shipping_total');
            $table->decimal('rush_delivery_fee', 12, 2)->default(0)->after('requested_delivery_date');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['requested_delivery_date', 'rush_delivery_fee']);
        });
    }
};
