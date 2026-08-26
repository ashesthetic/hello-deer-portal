<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Models\ScheduleShift;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);
    $this->superAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);
});

test('deleting a schedule requires a reason', function (): void {
    $schedule = Schedule::factory()->forWeek(ScheduleWeek::current())->create(['created_by' => $this->admin->id]);

    $this->actingAs($this->admin)
        ->delete(route('employee.schedules.destroy', $schedule), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    expect($schedule->fresh()->trashed())->toBeFalse();
});

test('deleting a schedule soft-deletes it and cascades to every shift under one correlation', function (): void {
    $schedule = Schedule::factory()->forWeek(ScheduleWeek::current())->create(['created_by' => $this->admin->id]);
    $employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $shift = ScheduleShift::factory()->create([
        'schedule_id' => $schedule->id,
        'user_id' => $employee->id,
        'shift_date' => $schedule->week_start_date,
    ]);

    $this->actingAs($this->admin)
        ->delete(route('employee.schedules.destroy', $schedule), ['reason' => 'Wrong week entered'])
        ->assertRedirect(route('employee.schedules.index'));

    expect($schedule->fresh()->trashed())->toBeTrue()
        ->and($shift->fresh()->trashed())->toBeTrue();
});

test('a trashed schedule no longer appears on the plain index', function (): void {
    $schedule = Schedule::factory()->forWeek(ScheduleWeek::current()->previous())->create(['created_by' => $this->admin->id]);
    $schedule->deleteWithReason('test');

    $response = $this->actingAs($this->admin)->get(route('employee.schedules.index'));

    $response->assertOk();
    $response->assertViewHas('schedules', fn ($schedules) => ! $schedules->contains('id', $schedule->id));
});

test('only a super admin can restore a deleted schedule', function (): void {
    $schedule = Schedule::factory()->forWeek(ScheduleWeek::current())->create(['created_by' => $this->admin->id]);
    $schedule->deleteWithReason('test');

    $this->actingAs($this->admin)
        ->post(route('employee.schedules.restore', $schedule))
        ->assertForbidden();

    $this->actingAs($this->superAdmin)
        ->post(route('employee.schedules.restore', $schedule))
        ->assertRedirect(route('employee.schedules.index'));

    expect($schedule->fresh()->trashed())->toBeFalse();
});
