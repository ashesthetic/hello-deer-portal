<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per (user_id, work_date) — an employee's total worked minutes
 * for a day, either pushed from a published Employee schedule week or
 * entered by hand. work_date is a plain calendar date (no
 * HasBusinessDate/BusinessDateCast): a pushed row copies
 * ScheduleShift.shift_date verbatim and a manual row is a date someone
 * typed directly, so there's no timestamp anywhere in the flow for
 * BusinessDayResolver's cutover math to apply to — the identical reason
 * ScheduleShift.shift_date itself is a plain date, not a business date.
 *
 * schedule_id is provenance only, deliberately not a display dependency
 * — never joined against for rendering, so a soft-deleted (or, in
 * principle, since force-delete is banned outright, never actually
 * hard-deleted) schedule can't make a work_hours row disappear or error.
 *
 * adjusted_at/adjusted_by are what protect a hand correction from being
 * silently overwritten by a second schedule push — see
 * Modules\WorkHours\Services\WorkHoursPushService (Phase 2) and
 * .claude/rules/derived-records.md (Phase 4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_hours', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();

            $table->date('work_date');

            $table->unsignedInteger('worked_minutes');
            $table->unsignedInteger('scheduled_minutes')->nullable();

            $table->string('source');
            $table->foreignId('schedule_id')->nullable()->constrained('schedules')->nullOnDelete();

            $table->timestamp('adjusted_at')->nullable();
            $table->foreignId('adjusted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('notes')->nullable();

            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            // Unique on (user_id, work_date), ignoring soft-deleted rows
            // — the same hand-rolled composite shadow-column technique
            // fuel_volume_entries/schedules use (.claude/rules/soft-deletes.md's
            // "Unique constraints" section); uniqueActive() only covers a
            // single column.
            $table->unsignedBigInteger('user_date_active_uid')
                ->nullable()
                ->storedAs('CASE WHEN `deleted_at` IS NULL THEN 0 ELSE NULL END');
            $table->unique(['user_id', 'work_date', 'user_date_active_uid'], 'work_hours_user_date_unique');

            // Date-range filtering on its own, independent of user_id.
            $table->index('work_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_hours');
    }
};
