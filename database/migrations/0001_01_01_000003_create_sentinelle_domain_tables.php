<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Schéma métier de Sentinelle Santé.
 *
 * Les installations historiques ont été créées avec `database/schema.sql`.
 * Cette migration reprend le même schéma pour que `php artisan migrate:fresh
 * --seed` soit la seule commande nécessaire sur une base neuve, tout en
 * restant sans effet sur une base déjà initialisée (garde-fous `hasTable` /
 * `hasColumn`).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('localities')) {
            Schema::create('localities', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80)->unique();
                $table->string('district', 80)->nullable();
                $table->decimal('latitude', 9, 6)->nullable();
                $table->decimal('longitude', 9, 6)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('syndromes')) {
            Schema::create('syndromes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('label', 80);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('users')) {
            if (!Schema::hasColumn('users', 'role')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->enum('role', ['asc', 'superviseur', 'admin'])
                        ->default('asc')
                        ->after('password');
                });
            }

            if (!Schema::hasColumn('users', 'locality_id')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->unsignedBigInteger('locality_id')->nullable()->after('role');
                });

                if (DB::getDriverName() !== 'sqlite') {
                    Schema::table('users', function (Blueprint $table) {
                        $table->foreign('locality_id')
                            ->references('id')
                            ->on('localities')
                            ->nullOnDelete();
                    });
                }
            }

            if (!Schema::hasColumn('users', 'is_active')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->boolean('is_active')->default(true)->after('locality_id');
                });
            }
        }

        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->string('key', 50)->primary();
                $table->string('value', 100);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamp('updated_at')->nullable();

                $table->foreign('updated_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasTable('reports')) {
            Schema::create('reports', function (Blueprint $table) {
                $table->id();
                $table->char('public_token', 36)->unique();
                $table->unsignedBigInteger('locality_id');
                $table->unsignedBigInteger('syndrome_id');
                $table->date('onset_date');
                $table->date('reported_on');
                $table->enum('age_group', ['0-4', '5-14', '15-49', '50-64', '65+']);
                $table->enum('sex', ['F', 'M']);
                $table->unsignedTinyInteger('household_count')->default(1);
                $table->enum('source', ['citoyen', 'asc'])->default('citoyen');
                $table->unsignedBigInteger('reporter_user_id')->nullable();
                $table->json('severity_signs')->nullable();
                $table->enum('vigilance_level', ['faible', 'modere', 'eleve'])->nullable();
                $table->boolean('is_demo')->default(false);
                $table->timestamp('created_at')->nullable();

                $table->index(['locality_id', 'syndrome_id', 'reported_on'], 'idx_reports_loc_syn_reported');
                $table->index('reported_on', 'idx_reports_reported_on');
                $table->index('vigilance_level', 'idx_reports_vigilance');

                $table->foreign('locality_id')
                    ->references('id')
                    ->on('localities')
                    ->restrictOnDelete();
                $table->foreign('syndrome_id')
                    ->references('id')
                    ->on('syndromes')
                    ->restrictOnDelete();
                $table->foreign('reporter_user_id')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasTable('alerts')) {
            Schema::create('alerts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('locality_id');
                $table->unsignedBigInteger('syndrome_id');
                $table->enum('status', ['detectee', 'validee', 'rejetee', 'cloturee', 'obsolete'])
                    ->default('detectee');
                $table->unsignedInteger('recent_cases');
                $table->decimal('ref_mean', 8, 2);
                $table->decimal('threshold', 8, 2);
                $table->json('params_snapshot');
                $table->timestamp('detected_at');
                $table->unsignedBigInteger('decided_by')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'detected_at'], 'idx_alerts_status_detected');
                $table->index(['locality_id', 'syndrome_id', 'status'], 'idx_alerts_pair_status');

                $table->foreign('locality_id')
                    ->references('id')
                    ->on('localities')
                    ->restrictOnDelete();
                $table->foreign('syndrome_id')
                    ->references('id')
                    ->on('syndromes')
                    ->restrictOnDelete();
                $table->foreign('decided_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasTable('alert_events')) {
            Schema::create('alert_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('alert_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('from_status', 20)->nullable();
                $table->string('to_status', 20);
                $table->text('comment')->nullable();
                $table->json('snapshot')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['alert_id', 'created_at'], 'idx_alert_events_alert');

                $table->foreign('alert_id')
                    ->references('id')
                    ->on('alerts')
                    ->cascadeOnDelete();
                $table->foreign('user_id')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasTable('messages')) {
            Schema::create('messages', function (Blueprint $table) {
                $table->id();
                $table->string('title', 150);
                $table->text('body');
                $table->unsignedBigInteger('syndrome_id')->nullable();
                $table->unsignedBigInteger('alert_id')->nullable();
                $table->unsignedBigInteger('author_id')->nullable();
                $table->boolean('is_published')->default(true);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->index(['is_published', 'published_at'], 'idx_messages_published');

                $table->foreign('syndrome_id')
                    ->references('id')
                    ->on('syndromes')
                    ->nullOnDelete();
                $table->foreign('alert_id')
                    ->references('id')
                    ->on('alerts')
                    ->nullOnDelete();
                $table->foreign('author_id')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasTable('message_localities')) {
            Schema::create('message_localities', function (Blueprint $table) {
                $table->unsignedBigInteger('message_id');
                $table->unsignedBigInteger('locality_id');

                $table->primary(['message_id', 'locality_id']);

                $table->foreign('message_id')
                    ->references('id')
                    ->on('messages')
                    ->cascadeOnDelete();
                $table->foreign('locality_id')
                    ->references('id')
                    ->on('localities')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('message_localities');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('alert_events');
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('settings');

        if (Schema::hasTable('users')) {
            if (Schema::hasColumn('users', 'locality_id') && DB::getDriverName() !== 'sqlite') {
                Schema::table('users', function (Blueprint $table) {
                    $table->dropForeign(['locality_id']);
                });
            }

            foreach (['is_active', 'locality_id', 'role'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    Schema::table('users', function (Blueprint $table) use ($column) {
                        $table->dropColumn($column);
                    });
                }
            }
        }

        Schema::dropIfExists('syndromes');
        Schema::dropIfExists('localities');
    }
};
