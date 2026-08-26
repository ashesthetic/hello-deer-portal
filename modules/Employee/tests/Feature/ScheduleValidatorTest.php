<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Models\ScheduleShift;
use Modules\Employee\Services\ScheduleValidator;

/**
 * @return array{id: int|null, user_id: int, shift_date: string, starts_at: string, ends_at: string, notes: string|null}
 */
function shiftRow(int $userId, string $date, string $starts, string $ends, ?int $id = null): array
{
    return ['id' => $id, 'user_id' => $userId, 'shift_date' => $date, 'starts_at' => $starts, 'ends_at' => $ends, 'notes' => null];
}

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $this->employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $this->employee2 = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $this->actingAs($this->manager);

    $this->validator = app(ScheduleValidator::class);
    $this->week = ScheduleWeek::current();
    $this->schedule = Schedule::factory()->forWeek($this->week)->create(['created_by' => $this->manager->id]);
});

// --- Hard errors ---

test('a valid week of shifts validates with no errors', function (): void {
    $rows = collect([shiftRow($this->employee->id, $this->week->startDate->toDateString(), '09:00', '17:00')]);

    expect($this->validator->validate($this->schedule, $rows)->isValid())->toBeTrue();
});

test('a shift longer than max_shift_minutes is a hard error', function (): void {
    config(['schedule.max_shift_minutes' => 600]);

    $rows = collect([shiftRow($this->employee->id, $this->week->startDate->toDateString(), '06:00', '18:00')]); // 12h

    $result = $this->validator->validate($this->schedule, $rows);

    expect($result->isValid())->toBeFalse()
        ->and(collect($result->errors)->pluck('message')->implode(' '))->toContain('longer than the maximum');
});

test('shift_date outside the parent week is rejected, on both boundaries', function (): void {
    $rows = collect([
        shiftRow($this->employee->id, $this->week->startDate->subDay()->toDateString(), '09:00', '17:00'),
        shiftRow($this->employee2->id, $this->week->endDate()->addDay()->toDateString(), '09:00', '17:00'),
    ]);

    $result = $this->validator->validate($this->schedule, $rows);

    expect($result->errors)->toHaveCount(2);
});

test('garbage in a time field produces a field error, not a zero time', function (): void {
    $rows = collect([shiftRow($this->employee->id, $this->week->startDate->toDateString(), 'not-a-time', '17:00')]);

    expect($this->validator->validate($this->schedule, $rows)->isValid())->toBeFalse();
});

test('a manually typed 9:35am and a 4:15am (outside the preset range) both validate cleanly', function (): void {
    $rows = collect([
        shiftRow($this->employee->id, $this->week->startDate->toDateString(), '9:35am', '5:00pm'),
        shiftRow($this->employee2->id, $this->week->days()[1]->toDateString(), '04:15', '12:00'),
    ]);

    expect($this->validator->validate($this->schedule, $rows)->isValid())->toBeTrue();
});

// --- Overlap: a warning, not a hard error — a real store legitimately
// schedules the same employee twice over the same window sometimes
// (covering two roles, a deliberate handoff), so this never blocks a
// save, but the detection itself (and the cross-schedule/overnight
// window it's computed over) is otherwise unchanged. ---

test('an employee finishing 6:30am Wednesday and also starting at 6:00am Wednesday saves, with a warning about it', function (): void {
    $tuesday = $this->week->days()[1]->toDateString();
    $wednesday = $this->week->days()[2]->toDateString();

    $rows = collect([
        shiftRow($this->employee->id, $tuesday, '22:00', '06:30'),
        shiftRow($this->employee->id, $wednesday, '06:00', '14:00'),
    ]);

    $result = $this->validator->validate($this->schedule, $rows);

    expect($result->isValid())->toBeTrue()
        ->and(collect($result->warnings)->pluck('message')->implode(' '))->toContain('Overlapping');
});

test('a Sunday overnight shift on one week is still seen by the following week\'s Monday overlap check, as a warning', function (): void {
    $sunday = $this->week->endDate()->toDateString();

    ScheduleShift::factory()->create([
        'schedule_id' => $this->schedule->id,
        'user_id' => $this->employee->id,
        'shift_date' => $sunday,
        'starts_at' => '22:00:00',
        'ends_at' => '06:00:00', // spills into the following Monday morning
    ]);

    $nextWeek = $this->week->next();
    $nextSchedule = Schedule::factory()->forWeek($nextWeek)->create(['created_by' => $this->manager->id]);

    $rows = collect([shiftRow($this->employee->id, $nextWeek->startDate->toDateString(), '05:00', '13:00')]);

    $result = $this->validator->validate($nextSchedule, $rows);

    expect($result->isValid())->toBeTrue()
        ->and(collect($result->warnings)->pluck('message')->implode(' '))->toContain('Overlapping');
});

test('a Sunday overnight shift spilling into Monday does not conflict with a Monday shift starting after it ends', function (): void {
    $sunday = $this->week->endDate()->toDateString();

    ScheduleShift::factory()->create([
        'schedule_id' => $this->schedule->id,
        'user_id' => $this->employee->id,
        'shift_date' => $sunday,
        'starts_at' => '22:00:00',
        'ends_at' => '06:00:00',
    ]);

    $nextWeek = $this->week->next();
    $nextSchedule = Schedule::factory()->forWeek($nextWeek)->create(['created_by' => $this->manager->id]);

    $rows = collect([shiftRow($this->employee->id, $nextWeek->startDate->toDateString(), '09:00', '17:00')]);

    expect($this->validator->validate($nextSchedule, $rows)->isValid())->toBeTrue();
});

test('overlapping shifts for the same employee on the same day save, with a warning', function (): void {
    $monday = $this->week->startDate->toDateString();

    $rows = collect([
        shiftRow($this->employee->id, $monday, '09:00', '17:00'),
        shiftRow($this->employee->id, $monday, '16:00', '20:00'),
    ]);

    $result = $this->validator->validate($this->schedule, $rows);

    expect($result->isValid())->toBeTrue()
        ->and(collect($result->warnings)->pluck('message')->implode(' '))->toContain('Overlapping');
});

test('identical times for two different employees are fine', function (): void {
    $monday = $this->week->startDate->toDateString();

    $rows = collect([
        shiftRow($this->employee->id, $monday, '09:00', '17:00'),
        shiftRow($this->employee2->id, $monday, '09:00', '17:00'),
    ]);

    expect($this->validator->validate($this->schedule, $rows)->isValid())->toBeTrue();
});

test('back-to-back shifts touching exactly at the boundary are fine', function (): void {
    $monday = $this->week->startDate->toDateString();

    $rows = collect([
        shiftRow($this->employee->id, $monday, '09:00', '17:00'),
        shiftRow($this->employee->id, $monday, '17:00', '21:00'),
    ]);

    expect($this->validator->validate($this->schedule, $rows)->isValid())->toBeTrue();
});

test('editing an existing shift does not conflict with its own previous version', function (): void {
    $monday = $this->week->startDate->toDateString();

    $existing = ScheduleShift::factory()->create([
        'schedule_id' => $this->schedule->id,
        'user_id' => $this->employee->id,
        'shift_date' => $monday,
        'starts_at' => '09:00:00',
        'ends_at' => '17:00:00',
    ]);

    // Re-submitted as part of the same schedule's batch, times unchanged.
    $rows = collect([shiftRow($this->employee->id, $monday, '09:00', '17:00', $existing->id)]);

    expect($this->validator->validate($this->schedule, $rows)->isValid())->toBeTrue();
});

// --- Soft warnings: never block ---

test('an employee over the daily overtime threshold gets a warning, not a blocking error', function (): void {
    config(['schedule.overtime.daily_minutes' => 480]);

    $rows = collect([shiftRow($this->employee->id, $this->week->startDate->toDateString(), '08:00', '18:00')]); // 10h

    $result = $this->validator->validate($this->schedule, $rows);

    expect($result->isValid())->toBeTrue()
        ->and($result->hasWarnings())->toBeTrue();
});

test('an employee over the weekly overtime threshold across several days gets a warning, not a blocking error', function (): void {
    config(['schedule.overtime.weekly_minutes' => 2400]); // 40h

    $rows = collect(range(0, 5))->map(fn (int $i): array => shiftRow($this->employee->id, $this->week->days()[$i]->toDateString(), '08:00', '16:00')); // 6 x 8h = 48h

    $result = $this->validator->validate($this->schedule, $rows);

    expect($result->isValid())->toBeTrue()
        ->and(collect($result->warnings)->pluck('message')->implode(' '))->toContain('this week');
});

test('an overnight shift crossing a DST boundary produces a warning and still saves', function (): void {
    $week = ScheduleWeek::for('2026-10-31'); // week containing Nov 1 2026's fall-back transition
    $schedule = Schedule::factory()->forWeek($week)->create(['created_by' => $this->manager->id]);

    $rows = collect([shiftRow($this->employee->id, '2026-10-31', '22:00', '06:00')]);

    $result = $this->validator->validate($schedule, $rows);

    expect($result->isValid())->toBeTrue()
        ->and(collect($result->warnings)->pluck('message')->implode(' '))->toContain('daylight-saving');
});

test('an overnight shift NOT crossing a DST boundary produces no such warning', function (): void {
    $rows = collect([shiftRow($this->employee->id, $this->week->startDate->toDateString(), '22:00', '06:00')]);

    $result = $this->validator->validate($this->schedule, $rows);

    expect(collect($result->warnings)->pluck('message')->implode(' '))->not->toContain('daylight-saving');
});

test('a day with no shifts produces a warning', function (): void {
    $rows = collect([shiftRow($this->employee->id, $this->week->startDate->toDateString(), '09:00', '17:00')]);

    $messages = collect($this->validator->validate($this->schedule, $rows)->warnings)->pluck('message')->implode(' ');

    expect($messages)->toContain('No shifts scheduled');
});

test('an active employee with zero hours this week produces a warning', function (): void {
    $rows = collect([shiftRow($this->employee->id, $this->week->startDate->toDateString(), '09:00', '17:00')]);

    $messages = collect($this->validator->validate($this->schedule, $rows)->warnings)->pluck('message')->implode(' ');

    expect($messages)->toContain($this->employee2->name);
});

test('less than 8 hours between an employee\'s shifts produces a warning', function (): void {
    $monday = $this->week->startDate->toDateString();
    $tuesday = $this->week->days()[1]->toDateString();

    $rows = collect([
        shiftRow($this->employee->id, $monday, '14:00', '22:00'),
        shiftRow($this->employee->id, $tuesday, '05:00', '13:00'), // 7h gap
    ]);

    $result = $this->validator->validate($this->schedule, $rows);

    expect($result->isValid())->toBeTrue()
        ->and(collect($result->warnings)->pluck('message')->implode(' '))->toContain('Less than 8 hours');
});

test('at least 8 hours between shifts produces no short-rest warning', function (): void {
    $monday = $this->week->startDate->toDateString();
    $tuesday = $this->week->days()[1]->toDateString();

    $rows = collect([
        shiftRow($this->employee->id, $monday, '09:00', '17:00'),
        shiftRow($this->employee->id, $tuesday, '01:00', '09:00'), // exactly 8h gap
    ]);

    $messages = collect($this->validator->validate($this->schedule, $rows)->warnings)->pluck('message')->implode(' ');

    expect($messages)->not->toContain('Less than 8 hours');
});
