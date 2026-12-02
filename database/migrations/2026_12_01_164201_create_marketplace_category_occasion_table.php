<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('marketplace_category_occasion', function (Blueprint $table) {
            $table->foreignId('marketplace_category_id');
            $table->foreignId('marketplace_occasion_id');
            $table->unique(['marketplace_category_id', 'marketplace_occasion_id'], 'mcao_pair_unique');
            $table->index('marketplace_occasion_id', 'mcao_occasion_idx');
            $table->foreign('marketplace_category_id', 'mcao_category_fk')
                ->references('id')->on('marketplace_categories')->cascadeOnDelete();
            $table->foreign('marketplace_occasion_id', 'mcao_occasion_fk')
                ->references('id')->on('marketplace_occasions')->cascadeOnDelete();
        });

        DB::table('marketplace_occasions')
            ->whereNotNull('marketplace_category_id')
            ->orderBy('id')
            ->get(['id', 'marketplace_category_id'])
            ->each(fn (object $occasion) => DB::table('marketplace_category_occasion')->insertOrIgnore([
                'marketplace_category_id' => $occasion->marketplace_category_id,
                'marketplace_occasion_id' => $occasion->id,
            ]));

        Schema::table('marketplace_occasions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('marketplace_category_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('marketplace_occasions', function (Blueprint $table): void {
            $table->foreignId('marketplace_category_id')->nullable()->constrained()->nullOnDelete();
        });

        DB::table('marketplace_category_occasion')
            ->orderBy('marketplace_occasion_id')
            ->orderBy('marketplace_category_id')
            ->get(['marketplace_category_id', 'marketplace_occasion_id'])
            ->groupBy('marketplace_occasion_id')
            ->each(function ($links, int|string $occasionId): void {
                DB::table('marketplace_occasions')->where('id', $occasionId)->update([
                    'marketplace_category_id' => $links->first()->marketplace_category_id,
                ]);
            });

        Schema::dropIfExists('marketplace_category_occasion');
    }
};
