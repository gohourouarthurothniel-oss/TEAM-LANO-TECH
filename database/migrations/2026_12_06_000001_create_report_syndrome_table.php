<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Table pivot des syndromes multiples d'un signalement.
 *
 * `reports.syndrome_id` reste la source du syndrome principal (premier
 * syndrome sélectionné) pour toutes les requêtes historiques. La table pivot
 * porte l'ensemble des syndromes déclarés.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('report_syndrome')) {
            Schema::create('report_syndrome', function (Blueprint $table) {
                $table->id();
                $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
                $table->foreignId('syndrome_id')->constrained('syndromes')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['report_id', 'syndrome_id']);
            });
        }

        // Backfill des signalements existants : le syndrome principal reste
        // toujours présent, même pour les bases antérieures à la migration.
        if (Schema::hasTable('reports') && Schema::hasTable('report_syndrome')) {
            DB::table('reports')
                ->select('id', 'syndrome_id')
                ->orderBy('id')
                ->chunkById(500, function ($reports) {
                    $now = now();
                    $rows = $reports->map(fn ($report) => [
                        'report_id' => $report->id,
                        'syndrome_id' => $report->syndrome_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all();

                    if ($rows !== []) {
                        DB::table('report_syndrome')->insertOrIgnore($rows);
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('report_syndrome');
    }
};
