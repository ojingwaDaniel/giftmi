<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seller_profiles', function (Blueprint $table): void {
            $table->json('pending_profile_changes')->nullable();
            $table->string('profile_update_status', 24)->nullable()->index();
            $table->timestamp('profile_update_submitted_at')->nullable();
            $table->timestamp('profile_update_reviewed_at')->nullable();
            $table->foreignId('profile_update_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('profile_update_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('seller_profiles', function (Blueprint $table): void {
            $table->dropForeign(['profile_update_reviewed_by']);
            $table->dropIndex(['profile_update_status']);
            $table->dropColumn([
                'pending_profile_changes', 'profile_update_status', 'profile_update_submitted_at',
                'profile_update_reviewed_at', 'profile_update_reviewed_by', 'profile_update_notes',
            ]);
        });
    }
};
