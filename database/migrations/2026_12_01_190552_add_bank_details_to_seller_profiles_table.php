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
        Schema::table('seller_profiles', function (Blueprint $table) {
            $table->string('payout_bank_code', 16)->nullable();
            $table->string('payout_bank_name')->nullable();
            $table->string('payout_account_name')->nullable();
            $table->text('payout_account_number')->nullable();
            $table->timestamp('payout_details_verified_at')->nullable();
            $table->string('payout_recipient_code')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seller_profiles', function (Blueprint $table) {
            $table->dropColumn(['payout_bank_code', 'payout_bank_name', 'payout_account_name', 'payout_account_number', 'payout_details_verified_at', 'payout_recipient_code']);
        });
    }
};
