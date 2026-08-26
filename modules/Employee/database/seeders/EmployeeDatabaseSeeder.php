<?php

declare(strict_types=1);

namespace Modules\Employee\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Models\ScheduleShift;

/**
 * Local dev only. Idempotent per week the same way EntryDatabaseSeeder/
 * FuelVolumeDatabaseSeeder are — a week that already has a schedule
 * (active or trashed) is skipped, so re-running `php artisan db:seed`
 * never duplicates a week or trips the (store_id, week_start_date)
 * uniqueness constraint. Called automatically by CoreDatabaseSeeder's
 * module-seeder convention — see database/seeders/DatabaseSeeder.php.
 *
 * Produces every scenario Phase 2's brief asks for: the current week
 * published, next week as a draft, a soft-deleted week, an
 * overtime-triggering week for one employee, an overnight shift
 * crossing into the next day, a Sunday overnight shift spilling into
 * the following Monday, and a shift belonging to a deactivated
 * employee.
 */
final class EmployeeDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $owner = User::query()->where('email', 'owner@hellodeer.test')->first();

        if ($owner === null) {
            $this->command->warn('EmployeeDatabaseSeeder: no owner user found — skipping.');

            return;
        }

        $employees = User::query()
            ->whereIn('email', ['admin@hellodeer.test', 'manager@hellodeer.test', 'staff@hellodeer.test'])
            ->get()
            ->keyBy('email');

        if ($employees->count() < 3) {
            $this->command->warn('EmployeeDatabaseSeeder: expected seeded admin/manager/staff users not found — skipping.');

            return;
        }

        $admin = $employees['admin@hellodeer.test'];
        $manager = $employees['manager@hellodeer.test'];
        $staff = $employees['staff@hellodeer.test'];

        // A dedicated deactivated-but-not-deleted employee — the edge
        // case the employee contract/picker (Phase 3) has to get right:
        // excluded from new scheduling, but any shift already assigned
        // to them keeps rendering correctly. Distinct from
        // former-employee@hellodeer.test (Users' own seeder), which is
        // fully soft-deleted, not just deactivated — is_active alone is
        // enough to fail the "is_active AND status===Active" picker
        // check (Phase 1's resolved definition) without this seeder
        // needing to import Modules\Users\Enums\EmploymentStatus itself.
        $deactivated = User::query()->where('email', 'deactivated-employee@hellodeer.test')->first()
            ?? User::factory()->create([
                'email' => 'deactivated-employee@hellodeer.test',
                'name' => 'Deactivated Employee',
                'is_active' => false,
            ]);

        $currentWeek = ScheduleWeek::current();
        $nextWeek = $currentWeek->next();
        $weekAfterNext = $nextWeek->next();

        $this->seedCurrentWeekPublished($currentWeek, $owner, $admin, $manager, $staff, $deactivated);
        $this->seedNextWeekDraft($nextWeek, $owner, $staff);
        $this->seedTrashedWeek($weekAfterNext, $owner, $staff);

        $this->command->info('EmployeeDatabaseSeeder: seeded current (published), next (draft), and one soft-deleted schedule week (skipped weeks that already had one).');
    }

    private function seedCurrentWeekPublished(ScheduleWeek $week, User $owner, User $admin, User $manager, User $staff, User $deactivated): void
    {
        if ($this->weekAlreadySeeded($week)) {
            return;
        }

        $schedule = Schedule::factory()->forWeek($week)->published()->create([
            'created_by' => $owner->id,
            'published_by' => $owner->id,
        ]);

        // Ordinary Monday-Friday shifts for two employees.
        foreach ([$admin, $manager] as $employee) {
            foreach (range(0, 4) as $dayOffset) {
                ScheduleShift::factory()->create([
                    'schedule_id' => $schedule->id,
                    'user_id' => $employee->id,
                    'shift_date' => $week->startDate->addDays($dayOffset),
                ]);
            }
        }

        // An overtime-triggering week for staff: Monday is a 10-hour
        // day (over the 480min daily threshold), and six days total
        // (50h = 3000min) is well over the 2640min weekly threshold.
        foreach (range(0, 5) as $dayOffset) {
            ScheduleShift::factory()->create([
                'schedule_id' => $schedule->id,
                'user_id' => $staff->id,
                'shift_date' => $week->startDate->addDays($dayOffset),
                'starts_at' => '08:00:00',
                'ends_at' => $dayOffset === 0 ? '18:00:00' : '16:00:00',
            ]);
        }

        // An overnight shift crossing into the next day — Tuesday
        // 10:00pm to Wednesday 6:30am (8.5 hours).
        ScheduleShift::factory()->overnight()->create([
            'schedule_id' => $schedule->id,
            'user_id' => $manager->id,
            'shift_date' => $week->startDate->addDays(1),
        ]);

        // A Sunday overnight shift spilling into the following Monday —
        // still belongs to THIS week (the day it starts), per the
        // brief's own "belongs to the day it starts" rule. Deliberately
        // a different employee than the Tuesday overnight shift, and a
        // different employee than next week's Monday shifts, so this
        // doesn't accidentally also exercise the cross-midnight overlap
        // check — that's Phase 3 validator territory, not this seeder's
        // job.
        ScheduleShift::factory()->overnight()->create([
            'schedule_id' => $schedule->id,
            'user_id' => $admin->id,
            'shift_date' => $week->endDate(),
        ]);

        // A shift belonging to an employee who has since been
        // deactivated — still renders, still counts toward hours,
        // absent from the picker (Phase 3).
        ScheduleShift::factory()->create([
            'schedule_id' => $schedule->id,
            'user_id' => $deactivated->id,
            'shift_date' => $week->startDate,
            'starts_at' => '10:00:00',
            'ends_at' => '18:00:00',
        ]);
    }

    private function seedNextWeekDraft(ScheduleWeek $week, User $owner, User $staff): void
    {
        if ($this->weekAlreadySeeded($week)) {
            return;
        }

        $schedule = Schedule::factory()->forWeek($week)->create([
            'created_by' => $owner->id,
        ]);

        foreach (range(0, 2) as $dayOffset) {
            ScheduleShift::factory()->create([
                'schedule_id' => $schedule->id,
                'user_id' => $staff->id,
                'shift_date' => $week->startDate->addDays($dayOffset),
            ]);
        }
    }

    private function seedTrashedWeek(ScheduleWeek $week, User $owner, User $staff): void
    {
        if ($this->weekAlreadySeeded($week)) {
            return;
        }

        $schedule = Schedule::factory()->forWeek($week)->create([
            'created_by' => $owner->id,
        ]);

        ScheduleShift::factory()->create([
            'schedule_id' => $schedule->id,
            'user_id' => $staff->id,
            'shift_date' => $week->startDate,
        ]);

        $schedule->deleteWithReason('Seeded example — demonstrates the deleted-records view.');
    }

    private function weekAlreadySeeded(ScheduleWeek $week): bool
    {
        return Schedule::query()->withTrashed()->where('week_start_date', $week->startDate->toDateString())->exists();
    }
}
