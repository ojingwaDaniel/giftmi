<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->string('type', 32)->default('support')->after('user_id');
            $table->foreignId('seller_profile_id')->nullable()->after('order_id')->constrained()->nullOnDelete();
            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->dropIndex(['type', 'created_at']);
            $table->dropConstrainedForeignId('seller_profile_id');
            $table->dropColumn('type');
        });
    }
};
