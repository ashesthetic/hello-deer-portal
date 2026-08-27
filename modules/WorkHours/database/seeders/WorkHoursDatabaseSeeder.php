<?php

declare(strict_types=1);

namespace Modules\WorkHours\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Core\Support\AppDate;
use Modules\WorkHours\Models\WorkHour;

/**
 * Local dev only. Idempotent per (user_id, work_date) the same way the
 * other Entry-adjacent seeders are — a day that already has a row
 * (active or trashed) for that employee is skipped, so re-running
 * `php artisan db:seed` never duplicates a row or trips the
 * (user_id, work_date) uniqueness constraint. Called automatically by
 * CoreDatabaseSeeder's module-seeder convention — see
 * database/seeders/DatabaseSeeder.php.
 *
 * Produces every scenario Phase 1's brief asks for: a pushed week (Mon-
 * Fri for one employee), one of those days manually adjusted, a manual-
 * only row for an employee with no shift that day, a soft-deleted row,
 * a row from an overnight shift, and a row belonging to a deactivated
 * employee.
 *
 * schedule_id is looked up as a bare integer via a raw query against
 * schedules — never Modules\Employee\Models\Schedule — the same
 * "a foreign key to another module's table is fine, importing its
 * model is not" boundary a migration's own ->constrained() already
 * relies on (docs/adr/0001-module-boundaries.md). This seeder has no
 * ScheduleHoursReader contract to depend on yet (that's Phase 2), so it
 * doesn't attempt to derive real shift data at all — every scenario
 * here is synthetic, plausible data, not a real push.
 */
final class WorkHoursDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $owner = User::query()->where('email', 'owner@hellodeer.test')->first();

        if ($owner === null) {
            $this->command->warn('WorkHoursDatabaseSeeder: no owner user found — skipping.');

            return;
        }

        $employees = User::query()
            ->whereIn('email', ['manager@hellodeer.test', 'staff@hellodeer.test'])
            ->get()
            ->keyBy('email');

        if ($employees->count() < 2) {
            $this->command->warn('WorkHoursDatabaseSeeder: expected seeded manager/staff users not found — skipping.');

            return;
        }

        $manager = $employees['manager@hellodeer.test'];
        $staff = $employees['staff@hellodeer.test'];

        // Same deactivated-but-not-deleted employee EmployeeDatabaseSeeder
        // seeds — reused by email rather than re-created, so both
        // modules' dev data point at the one record.
        $deactivated = User::query()->where('email', 'deactivated-employee@hellodeer.test')->first()
            ?? User::factory()->create([
                'email' => 'deactivated-employee@hellodeer.test',
                'name' => 'Deactivated Employee',
                'is_active' => false,
            ]);

        $scheduleId = DB::table('schedules')->where('status', 'published')->whereNull('deleted_at')->orderByDesc('id')->value('id');

        $today = AppDate::today();
        $created = 0;

        // A pushed week for $staff: Monday-Friday of the most recent
        // complete week, straight from a (synthetic) schedule push —
        // worked_minutes equals scheduled_minutes on every day here
        // except Tuesday, adjusted below.
        $weekStart = $today->subDays((int) $today->dayOfWeekIso + 6)->startOfDay();

        foreach (range(0, 4) as $dayOffset) {
            $workDate = $weekStart->addDays($dayOffset);

            if ($this->alreadySeeded($staff->id, $workDate->toDateString())) {
                continue;
            }

            WorkHour::factory()
                ->fromSchedule($scheduleId)
                ->create([
                    'user_id' => $staff->id,
                    'work_date' => $workDate,
                    'worked_minutes' => 480,
                    'scheduled_minutes' => 480,
                    'created_by' => $owner->id,
                ]);
            $created++;
        }

        // Tuesday of that same week, hand-corrected: the employee left
        // two hours early, so worked_minutes now diverges from what the
        // schedule said — the exact scenario a second push must skip.
        $tuesday = $weekStart->addDays(1)->toDateString();
        $tuesdayRow = WorkHour::query()->withTrashed()->where('user_id', $staff->id)->where('work_date', $tuesday)->first();

        if ($tuesdayRow !== null && ! $tuesdayRow->isAdjusted()) {
            $tuesdayRow->forceFill([
                'worked_minutes' => 360,
                'adjusted_at' => now(),
                'adjusted_by' => $manager->id,
                'notes' => 'Left two hours early — confirmed with employee.',
            ])->save();
        }

        // A manual-only row for $manager, no matching shift that day at
        // all — never pushed, never has a scheduled figure.
        $manualDate = $today->subDays(3)->toDateString();

        if (! $this->alreadySeeded($manager->id, $manualDate)) {
            WorkHour::factory()->create([
                'user_id' => $manager->id,
                'work_date' => $manualDate,
                'worked_minutes' => 240,
                'notes' => 'Covered an extra half-shift, not on the published schedule.',
                'created_by' => $owner->id,
            ]);
            $created++;
        }

        // A row from an overnight shift — 10:00pm to 6:30am, 8.5 hours
        // attributed entirely to its start date, per
        // ScheduleShift::durationMinutes()'s own convention. Deliberately
        // outside the pushed Mon-Fri week above — both are seeded for
        // $staff, and a colliding date would make the (user_id,
        // work_date) idempotency check above silently skip this one.
        $overnightDate = $today->subDays(12)->toDateString();

        if (! $this->alreadySeeded($staff->id, $overnightDate)) {
            WorkHour::factory()
                ->fromSchedule($scheduleId)
                ->create([
                    'user_id' => $staff->id,
                    'work_date' => $overnightDate,
                    'worked_minutes' => 510,
                    'scheduled_minutes' => 510,
                    'notes' => 'Overnight shift, 10:00pm–6:30am — attributed to the start date.',
                    'created_by' => $owner->id,
                ]);
            $created++;
        }

        // A row belonging to a deactivated employee — history doesn't
        // disappear when someone leaves.
        $deactivatedDate = $today->subDays(10)->toDateString();

        if (! $this->alreadySeeded($deactivated->id, $deactivatedDate)) {
            WorkHour::factory()->create([
                'user_id' => $deactivated->id,
                'work_date' => $deactivatedDate,
                'worked_minutes' => 420,
                'created_by' => $owner->id,
            ]);
            $created++;
        }

        // A soft-deleted row — Financial tier, so deleteWithReason() is
        // mandatory (a bare ->delete() throws). Also outside the pushed
        // week, for the same reason as $overnightDate above.
        $trashedDate = $today->subDays(13)->toDateString();

        if (! $this->alreadySeeded($staff->id, $trashedDate)) {
            $trashed = WorkHour::factory()->create([
                'user_id' => $staff->id,
                'work_date' => $trashedDate,
                'worked_minutes' => 300,
                'created_by' => $owner->id,
            ]);
            $trashed->deleteWithReason('Seeded example — demonstrates the deleted-records view.');
            $created++;
        }

        $this->command->info("WorkHoursDatabaseSeeder: seeded {$created} work hours row(s) (skipped days that already had one).");
    }

    private function alreadySeeded(int $userId, string $workDate): bool
    {
        return WorkHour::query()->withTrashed()->where('user_id', $userId)->where('work_date', $workDate)->exists();
    }
}
