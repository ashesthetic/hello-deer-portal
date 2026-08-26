<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per shift on a Schedule. shift_date/starts_at/ends_at are a
 * wall-clock intention, not an instant — a scheduled time, stored as a
 * local date plus two local time columns, never a single datetime/
 * timestamp (.claude/rules/datetime.md's "scheduled times" convention,
 * this module is the worked example). ends_at earlier than or equal to
 * starts_at means the shift crosses midnight — never a stored flag, see
 * Modules\Employee\Models\ScheduleShift::crossesMidnight(). A shift
 * belongs to the day it starts (shift_date), even when it ends the next
 * calendar day.
 *
 * store_id + BelongsToStore is carried here too, not just on the parent
 * Schedule — CLAUDE.md non-negotiable #4 is unconditional ("every
 * business-data model"), and Modules\Entry\Models\DailyEntryShift (a
 * cascade child of its own per-store parent, the closest existing
 * precedent) already confirms this: a child reached only through its
 * parent still carries its own store_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_shifts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            // restrictOnDelete(), not cascade — users are soft-deleted,
            // never hard-deleted, so this never fires in practice; it
            // exists only to stop a hard delete from silently orphaning
            // a shift row, per the brief's own reasoning.
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();

            $table->date('shift_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('notes')->nullable();

            $table->localTimestamps();
            $table->localSoftDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            // Powers both the overnight overlap check (queries by
            // employee + date range, not by schedule_id — see the
            // brief's own "next week's Monday must see a Sunday
            // overnight spillover" callout) and "this employee's
            // upcoming shifts".
            $table->index(['schedule_id', 'shift_date']);
            $table->index(['user_id', 'shift_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_shifts');
    }
};
