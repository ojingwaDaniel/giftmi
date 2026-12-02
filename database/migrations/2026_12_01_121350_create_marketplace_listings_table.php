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
        Schema::create('marketplace_listings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('title', 180);
            $table->text('description');
            $table->string('category', 100);
            $table->decimal('price', 12, 2);
            $table->char('currency', 3)->default('NGN');
            $table->string('image_path')->nullable();
            $table->string('sku', 64)->nullable();
            $table->unsignedInteger('stock_quantity')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('service_location', 150)->nullable();
            $table->text('availability_notes')->nullable();
            $table->string('status', 24)->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->unique(['seller_profile_id', 'sku']);
            $table->index(['status', 'type', 'submitted_at']);
            $table->index(['status', 'reviewed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marketplace_listings');
    }
};
