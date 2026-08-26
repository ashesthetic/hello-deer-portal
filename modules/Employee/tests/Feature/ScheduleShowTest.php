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
    $this->manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $this->actingAs($this->manager);
    $this->week = ScheduleWeek::current();
    $this->schedule = Schedule::factory()->forWeek($this->week)->published()->create(['created_by' => $this->manager->id]);
});

test('per-employee weekly total sums every shift regardless of day', function (): void {
    $employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id, 'name' => 'Priya Patel']);

    ScheduleShift::factory()->create([
        'schedule_id' => $this->schedule->id,
        'user_id' => $employee->id,
        'shift_date' => $this->week->days()[0],
        'starts_at' => '09:00:00',
        'ends_at' => '13:00:00', // 4h
    ]);
    ScheduleShift::factory()->create([
        'schedule_id' => $this->schedule->id,
        'user_id' => $employee->id,
        'shift_date' => $this->week->days()[2],
        'starts_at' => '09:00:00',
        'ends_at' => '15:30:00', // 6h30m
    ]);

    $response = $this->actingAs($this->manager)->get(route('employee.schedules.show', $this->schedule));

    $response->assertOk();
    $response->assertViewHas('rows', function ($rows) use ($employee) {
        $row = collect($rows)->firstWhere('user_id', $employee->id);

        return $row['totalMinutes'] === (4 * 60) + (6 * 60 + 30);
    });
    $response->assertSee('10h 30m');
});

test('the grand total sums every employee on the week', function (): void {
    $a = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $b = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    ScheduleShift::factory()->create(['schedule_id' => $this->schedule->id, 'user_id' => $a->id, 'shift_date' => $this->week->days()[0], 'starts_at' => '09:00:00', 'ends_at' => '17:00:00']); // 8h
    ScheduleShift::factory()->create(['schedule_id' => $this->schedule->id, 'user_id' => $b->id, 'shift_date' => $this->week->days()[1], 'starts_at' => '10:00:00', 'ends_at' => '14:00:00']); // 4h

    $response = $this->actingAs($this->manager)->get(route('employee.schedules.show', $this->schedule));

    $response->assertOk();
    $response->assertViewHas('grandTotalMinutes', 12 * 60);
});

test('an overnight shift shows the +1 marker on the show page', function (): void {
    $employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    ScheduleShift::factory()->overnight()->create([
        'schedule_id' => $this->schedule->id,
        'user_id' => $employee->id,
        'shift_date' => $this->week->days()[4],
    ]);

    $response = $this->actingAs($this->manager)->get(route('employee.schedules.show', $this->schedule));

    $response->assertOk();
    $response->assertSee('+1', false);
});

test('a deactivated employee still renders on the show page, badged inactive', function (): void {
    $employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id, 'is_active' => false, 'name' => 'Former Employee']);
    ScheduleShift::factory()->create(['schedule_id' => $this->schedule->id, 'user_id' => $employee->id, 'shift_date' => $this->week->days()[0]]);

    $response = $this->actingAs($this->manager)->get(route('employee.schedules.show', $this->schedule));

    $response->assertOk();
    $response->assertSee('Former Employee');
    $response->assertSee('Inactive');
});

test('the audit history component renders on the show page for a manager', function (): void {
    $response = $this->actingAs($this->manager)->get(route('employee.schedules.show', $this->schedule));

    $response->assertOk();
    $response->assertSee('Audit History');
});
