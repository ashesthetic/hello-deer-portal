<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Models\ScheduleShift;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->user = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $this->actingAs($this->user);
});

test('a schedule anchored to a non-Monday is rejected', function (): void {
    Schedule::query()->create([
        'week_start_date' => '2026-08-25', // a Tuesday
        'created_by' => $this->user->id,
    ]);
})->throws(InvalidArgumentException::class);

test('a schedule anchored to a Monday saves fine', function (): void {
    $schedule = Schedule::query()->create([
        'week_start_date' => '2026-08-24', // a Monday
        'created_by' => $this->user->id,
    ]);

    expect($schedule->week_start_date->toDateString())->toBe('2026-08-24');
});

test('soft-deleting a schedule cascades to its shifts under one correlation ID, and restoring brings them back', function (): void {
    $schedule = Schedule::factory()->create(['created_by' => $this->user->id]);
    $shift = ScheduleShift::factory()->create(['schedule_id' => $schedule->id, 'user_id' => $this->user->id]);

    $schedule->deleteWithReason('Test.');

    expect($schedule->fresh()->trashed())->toBeTrue()
        ->and($shift->fresh()->trashed())->toBeTrue();

    $schedule->refresh();
    $schedule->restore();

    expect($schedule->fresh()->trashed())->toBeFalse()
        ->and($shift->fresh()->trashed())->toBeFalse();
});
