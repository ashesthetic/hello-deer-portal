<?php

declare(strict_types=1);

namespace Modules\Employee\Contracts;

use Modules\Employee\DTOs\ScheduleWindow;

/**
 * The published seam for reading a schedule's shift hours —
 * Modules\WorkHours depends on this, never on
 * Modules\Employee\Models\Schedule/ScheduleShift directly, per
 * docs/adr/0001-module-boundaries.md. Dependency direction is one way:
 * WorkHours reads Employee through here; Employee must never reference
 * WorkHours models, services, or controllers.
 */
interface ScheduleHoursReader
{
    /**
     * The schedule's own publish status and week bounds, or null if no
     * schedule with that id exists at all (including a soft-deleted
     * one — a caller pushing against a deleted schedule should see
     * "not found", the same as any other dangling id).
     */
    public function scheduleWindow(int $scheduleId): ?ScheduleWindow;

    /**
     * Total scheduled minutes for each requested (user_id, date) pair,
     * summed across every shift that employee has that day within
     * $scheduleId. Overnight shifts are attributed to their start
     * date here — the one place that rule lives, so no caller
     * re-derives it (see ScheduleShift::durationMinutes()/
     * crossesMidnight()).
     *
     * A pair with no matching shift is simply absent from the returned
     * array — never present with a value of 0 — so a caller can tell
     * "nothing scheduled" apart from "a zero-length shift" without a
     * second call.
     *
     * @param  list<array{user_id: int, date: string}>  $pairs
     * @return array<string, int> keyed "{user_id}:{date}" (e.g. "42:2026-08-18")
     */
    public function scheduledMinutesFor(int $scheduleId, array $pairs): array;
}
