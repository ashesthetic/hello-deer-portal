<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The parent record of a store's weekly staff schedule — one row per
 * (store_id, week_start_date). week_start_date is always the Monday of
 * the week it represents (guaranteed in Modules\Employee\Models\Schedule's
 * saving hook and in the create/update form requests — never in the DB
 * itself); see Modules\Core\ValueObjects\ScheduleWeek, the one sanctioned
 * way to derive/validate a week's Monday. status/published_at/
 * published_by follow the draft -> published lifecycle (Phase 3's
 * ScheduleService::publish()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();

            $table->date('week_start_date');
            $table->string('status')->default('draft'); // Modules\Employee\Enums\ScheduleStatus
            $table->dateTime('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            // dateTime-typed, not timestamp — see
            // Modules\Core\Providers\CoreServiceProvider::registerSchemaMacros()'s
            // own docblock for why every migration written after the
            // Phase 0 timezone cutover uses these instead of the plain
            // timestamps()/softDeletes() helpers.
            $table->localTimestamps();
            $table->localSoftDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            // Unique on (store_id, week_start_date), ignoring soft-deleted
            // rows — the same hand-rolled composite shadow-column
            // technique daily_entries/fuel_volume_entries use
            // (.claude/rules/soft-deletes.md's "Unique constraints"
            // section); uniqueActive() only covers a single column.
            // Explicit, short index name — the default generated name
            // exceeds MySQL's 64-char identifier limit for this column
            // combination.
            $table->unsignedBigInteger('week_start_date_active_uid')
                ->nullable()
                ->storedAs('CASE WHEN `deleted_at` IS NULL THEN 0 ELSE NULL END');
            $table->unique(['store_id', 'week_start_date', 'week_start_date_active_uid'], 'schedules_store_week_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
