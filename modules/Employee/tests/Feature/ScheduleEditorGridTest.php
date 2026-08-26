<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Models\ScheduleShift;

/**
 * Phase 5 rebuilt the editor's grid: every active employee is a row
 * from the moment the page loads (no separate "add employee" step),
 * each day is a single Start/End <x-form.time-field> pair keyed
 * "{user_id}_{shift_date}" (UpdateScheduleRequest's own docblock), and
 * leaving both fields blank means a day off, not a validation error.
 */
beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $this->actingAs($this->manager);

    $this->week = ScheduleWeek::current();
    $this->schedule = Schedule::factory()->forWeek($this->week)->create(['created_by' => $this->manager->id]);
});

test('every active employee is a row on the edit page, even with zero shifts', function (): void {
    $withShifts = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id, 'name' => 'Has Shifts']);
    $withNone = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id, 'name' => 'No Shifts Yet']);

    ScheduleShift::factory()->create([
        'schedule_id' => $this->schedule->id,
        'user_id' => $withShifts->id,
        'shift_date' => $this->week->days()[0],
    ]);

    $response = $this->get(route('employee.schedules.edit', $this->schedule));

    $response->assertOk();
    $response->assertViewHas('rows', function ($rows) use ($withShifts, $withNone) {
        $ids = collect($rows)->pluck('user_id')->all();

        return in_array($withShifts->id, $ids, true) && in_array($withNone->id, $ids, true);
    });
});

test('an inactive employee with an existing shift still gets a row, badged inactive', function (): void {
    $deactivated = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id, 'is_active' => false]);

    ScheduleShift::factory()->create([
        'schedule_id' => $this->schedule->id,
        'user_id' => $deactivated->id,
        'shift_date' => $this->week->days()[0],
    ]);

    $response = $this->get(route('employee.schedules.edit', $this->schedule));

    $response->assertOk();
    $response->assertViewHas('rows', function ($rows) use ($deactivated) {
        $row = collect($rows)->firstWhere('user_id', $deactivated->id);

        return $row !== null && $row['inactive'] === true;
    });
});

test('a cell left blank on both fields is a day off, not an error, and removes an existing shift', function (): void {
    $employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $shift = ScheduleShift::factory()->create([
        'schedule_id' => $this->schedule->id,
        'user_id' => $employee->id,
        'shift_date' => $this->week->days()[0],
    ]);
    $cellKey = "{$employee->id}_{$this->week->days()[0]->toDateString()}";

    $response = $this->put(route('employee.schedules.update', $this->schedule), [
        'shifts' => [
            $cellKey => ['id' => $shift->id, 'user_id' => $employee->id, 'shift_date' => $this->week->days()[0]->toDateString(), 'starts_at' => '', 'ends_at' => ''],
        ],
    ]);

    $response->assertRedirect(route('employee.schedules.edit', $this->schedule));
    $response->assertSessionDoesntHaveErrors();
    expect($shift->fresh()->trashed())->toBeTrue()
        ->and($this->schedule->shifts()->count())->toBe(0);
});

test('a half-filled cell is a real validation error, not a silently-dropped day off', function (): void {
    $employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $cellKey = "{$employee->id}_{$this->week->days()[0]->toDateString()}";

    $response = $this->put(route('employee.schedules.update', $this->schedule), [
        'shifts' => [
            $cellKey => ['id' => '', 'user_id' => $employee->id, 'shift_date' => $this->week->days()[0]->toDateString(), 'starts_at' => '9:00am', 'ends_at' => ''],
        ],
    ]);

    $response->assertSessionHasErrors('shifts.'.$cellKey.'.ends_at');
    expect($this->schedule->shifts()->count())->toBe(0);
});

test('saving a cell with a new time updates the existing shift rather than duplicating it', function (): void {
    $employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $shift = ScheduleShift::factory()->create([
        'schedule_id' => $this->schedule->id,
        'user_id' => $employee->id,
        'shift_date' => $this->week->days()[0],
        'starts_at' => '09:00:00',
        'ends_at' => '17:00:00',
    ]);
    $cellKey = "{$employee->id}_{$this->week->days()[0]->toDateString()}";

    $response = $this->put(route('employee.schedules.update', $this->schedule), [
        'shifts' => [
            $cellKey => ['id' => $shift->id, 'user_id' => $employee->id, 'shift_date' => $this->week->days()[0]->toDateString(), 'starts_at' => '10:15am', 'ends_at' => '6:00pm'],
        ],
    ]);

    $response->assertSessionDoesntHaveErrors();
    expect($this->schedule->shifts()->count())->toBe(1)
        ->and($shift->fresh()->starts_at)->toBe('10:15:00')
        ->and($shift->fresh()->ends_at)->toBe('18:00:00');
});

test('a brand new cell with both fields filled creates a shift', function (): void {
    $employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $cellKey = "{$employee->id}_{$this->week->days()[1]->toDateString()}";

    $response = $this->put(route('employee.schedules.update', $this->schedule), [
        'shifts' => [
            $cellKey => ['id' => '', 'user_id' => $employee->id, 'shift_date' => $this->week->days()[1]->toDateString(), 'starts_at' => '9:00am', 'ends_at' => '5:00pm'],
        ],
    ]);

    $response->assertSessionDoesntHaveErrors();
    expect($this->schedule->shifts()->count())->toBe(1);

    $shift = $this->schedule->shifts()->first();
    expect($shift->user_id)->toBe($employee->id)
        ->and($shift->starts_at)->toBe('09:00:00');
});
