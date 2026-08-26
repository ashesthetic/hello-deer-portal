<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\Enums\ScheduleStatus;
use Modules\Employee\Exceptions\DuplicateScheduleWeekException;
use Modules\Employee\Exceptions\ScheduleValidationException;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Models\ScheduleShift;
use Modules\Employee\Services\ScheduleService;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $this->employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $this->actingAs($this->manager);

    $this->service = app(ScheduleService::class);
});

test('createWeek() creates a draft schedule for the given week', function (): void {
    $week = ScheduleWeek::current();

    $schedule = $this->service->createWeek($week, $this->manager->id);

    expect($schedule->week_start_date->toDateString())->toBe($week->startDate->toDateString())
        ->and($schedule->status)->toBe(ScheduleStatus::Draft)
        ->and($schedule->store_id)->toBe($this->store->id);
});

test('createWeek() refuses a duplicate week', function (): void {
    $week = ScheduleWeek::current();
    $this->service->createWeek($week, $this->manager->id);

    $this->service->createWeek($week, $this->manager->id);
})->throws(DuplicateScheduleWeekException::class);

test('saveShifts() writes all changes in one operation, upserting existing rows and deleting removed ones', function (): void {
    $week = ScheduleWeek::current();
    $schedule = $this->service->createWeek($week, $this->manager->id);

    $employee2 = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    $result = $this->service->saveShifts($schedule, collect([
        ['id' => null, 'user_id' => $this->employee->id, 'shift_date' => $week->startDate->toDateString(), 'starts_at' => '09:00', 'ends_at' => '17:00', 'notes' => null],
        ['id' => null, 'user_id' => $employee2->id, 'shift_date' => $week->startDate->toDateString(), 'starts_at' => '09:00', 'ends_at' => '17:00', 'notes' => null],
    ]), $this->manager->id);

    expect($result->isValid())->toBeTrue()
        ->and($schedule->shifts()->count())->toBe(2);

    $kept = $schedule->shifts()->where('user_id', $this->employee->id)->first();

    // Re-save with employee2's shift removed and employee's shift's time changed.
    $result = $this->service->saveShifts($schedule, collect([
        ['id' => $kept->id, 'user_id' => $this->employee->id, 'shift_date' => $week->startDate->toDateString(), 'starts_at' => '10:00', 'ends_at' => '18:00', 'notes' => null],
    ]), $this->manager->id);

    expect($result->isValid())->toBeTrue()
        ->and($schedule->shifts()->count())->toBe(1)
        ->and($kept->fresh()->starts_at)->toBe('10:00:00');
});

test('a mid-save failure rolls back completely — an invalid batch writes nothing', function (): void {
    $week = ScheduleWeek::current();
    $schedule = $this->service->createWeek($week, $this->manager->id);

    $result = $this->service->saveShifts($schedule, collect([
        ['id' => null, 'user_id' => $this->employee->id, 'shift_date' => $week->startDate->toDateString(), 'starts_at' => '09:00', 'ends_at' => '17:00', 'notes' => null],
        ['id' => null, 'user_id' => $this->employee->id, 'shift_date' => $week->startDate->toDateString(), 'starts_at' => 'not-a-time', 'ends_at' => '20:00', 'notes' => null],
    ]), $this->manager->id);

    expect($result->isValid())->toBeFalse()
        ->and($schedule->shifts()->count())->toBe(0);
});

test('overlapping shifts for the same employee save successfully, flagged only as a warning', function (): void {
    $week = ScheduleWeek::current();
    $schedule = $this->service->createWeek($week, $this->manager->id);

    $result = $this->service->saveShifts($schedule, collect([
        ['id' => null, 'user_id' => $this->employee->id, 'shift_date' => $week->startDate->toDateString(), 'starts_at' => '09:00', 'ends_at' => '17:00', 'notes' => null],
        ['id' => null, 'user_id' => $this->employee->id, 'shift_date' => $week->startDate->toDateString(), 'starts_at' => '16:00', 'ends_at' => '20:00', 'notes' => null],
    ]), $this->manager->id);

    expect($result->isValid())->toBeTrue()
        ->and($schedule->shifts()->count())->toBe(2)
        ->and(collect($result->warnings)->pluck('message')->implode(' '))->toContain('Overlapping');
});

test('copyFromWeek() maps each shift onto the matching weekday and preserves overnight shifts', function (): void {
    $sourceWeek = ScheduleWeek::current();
    $source = $this->service->createWeek($sourceWeek, $this->manager->id);

    ScheduleShift::factory()->create([
        'schedule_id' => $source->id,
        'user_id' => $this->employee->id,
        'shift_date' => $sourceWeek->days()[1], // Tuesday
        'starts_at' => '09:00:00',
        'ends_at' => '17:00:00',
    ]);
    ScheduleShift::factory()->overnight()->create([
        'schedule_id' => $source->id,
        'user_id' => $this->employee->id,
        'shift_date' => $sourceWeek->days()[4], // Friday
    ]);

    $targetWeek = $sourceWeek->next();
    $target = $this->service->createWeek($targetWeek, $this->manager->id);

    $result = $this->service->copyFromWeek($source, $target, $this->manager->id);

    expect($result->copiedCount)->toBe(2)
        ->and($result->skippedUserIds)->toBeEmpty();

    $copiedTuesday = $target->shifts()->whereDate('shift_date', $targetWeek->days()[1])->first();
    $copiedFriday = $target->shifts()->whereDate('shift_date', $targetWeek->days()[4])->first();

    expect($copiedTuesday)->not->toBeNull()
        ->and($copiedTuesday->starts_at)->toBe('09:00:00')
        ->and($copiedFriday)->not->toBeNull()
        ->and($copiedFriday->crossesMidnight())->toBeTrue()
        ->and($copiedFriday->starts_at)->toBe('22:00:00')
        ->and($copiedFriday->ends_at)->toBe('06:30:00');
});

test('copyFromWeek() skips a deactivated employee\'s shift and reports it, rather than copying quietly', function (): void {
    $sourceWeek = ScheduleWeek::current();
    $source = $this->service->createWeek($sourceWeek, $this->manager->id);

    $deactivated = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id, 'is_active' => false]);

    ScheduleShift::factory()->create([
        'schedule_id' => $source->id,
        'user_id' => $deactivated->id,
        'shift_date' => $sourceWeek->days()[0],
    ]);
    ScheduleShift::factory()->create([
        'schedule_id' => $source->id,
        'user_id' => $this->employee->id,
        'shift_date' => $sourceWeek->days()[0],
    ]);

    $target = $this->service->createWeek($sourceWeek->next(), $this->manager->id);

    $result = $this->service->copyFromWeek($source, $target, $this->manager->id);

    expect($result->copiedCount)->toBe(1)
        ->and($result->skippedUserIds)->toBe([$deactivated->id]);
});

test('publish() stamps published_at/published_by and moves status to published', function (): void {
    $schedule = $this->service->createWeek(ScheduleWeek::current(), $this->manager->id);

    $this->service->publish($schedule, $this->manager->id);

    $schedule->refresh();

    expect($schedule->status)->toBe(ScheduleStatus::Published)
        ->and($schedule->published_by)->toBe($this->manager->id)
        ->and($schedule->published_at)->not->toBeNull();
});

test('publish() refuses a week with hard validation errors', function (): void {
    $week = ScheduleWeek::current();
    $schedule = $this->service->createWeek($week, $this->manager->id);

    $this->service->saveShifts($schedule, collect([
        ['id' => null, 'user_id' => $this->employee->id, 'shift_date' => $week->startDate->toDateString(), 'starts_at' => '06:00', 'ends_at' => '23:00', 'notes' => null], // 17h > default 16h cap
    ]), $this->manager->id);

    // The overlong shift never got written (saveShifts() refused it), so
    // manually force an invalid row directly onto the schedule to prove
    // publish() itself re-validates rather than trusting saveShifts()
    // was the only path that could ever write a row.
    ScheduleShift::query()->create([
        'schedule_id' => $schedule->id,
        'user_id' => $this->employee->id,
        'shift_date' => $week->startDate,
        'starts_at' => '06:00:00',
        'ends_at' => '23:00:00',
    ]);

    $this->service->publish($schedule, $this->manager->id);
})->throws(ScheduleValidationException::class);

test('publish() succeeds even when only warnings are present', function (): void {
    $week = ScheduleWeek::current();
    $schedule = $this->service->createWeek($week, $this->manager->id);

    // One shift only — triggers "no shifts on the other six days" and
    // "other active employees at zero hours" warnings, no hard errors.
    $this->service->saveShifts($schedule, collect([
        ['id' => null, 'user_id' => $this->employee->id, 'shift_date' => $week->startDate->toDateString(), 'starts_at' => '09:00', 'ends_at' => '17:00', 'notes' => null],
    ]), $this->manager->id);

    $this->service->publish($schedule, $this->manager->id);

    expect($schedule->fresh()->status)->toBe(ScheduleStatus::Published);
});

test('unpublish() reverts to draft and clears the publish stamp', function (): void {
    $schedule = $this->service->createWeek(ScheduleWeek::current(), $this->manager->id);
    $this->service->publish($schedule, $this->manager->id);

    $this->service->unpublish($schedule);
    $schedule->refresh();

    expect($schedule->status)->toBe(ScheduleStatus::Draft)
        ->and($schedule->published_at)->toBeNull()
        ->and($schedule->published_by)->toBeNull();
});

test('clearWeek() soft-deletes every shift, each through its own audited instance', function (): void {
    $week = ScheduleWeek::current();
    $schedule = $this->service->createWeek($week, $this->manager->id);

    $this->service->saveShifts($schedule, collect([
        ['id' => null, 'user_id' => $this->employee->id, 'shift_date' => $week->startDate->toDateString(), 'starts_at' => '09:00', 'ends_at' => '17:00', 'notes' => null],
    ]), $this->manager->id);

    $this->service->clearWeek($schedule);

    expect($schedule->shifts()->count())->toBe(0)
        ->and($schedule->shifts()->withTrashed()->count())->toBe(1);
});
