<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\Enums\ScheduleStatus;
use Modules\Employee\Models\Schedule;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $this->superAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);
});

test('a manager sees a direct Edit link on the index, not just View', function (): void {
    $schedule = Schedule::factory()->forWeek(ScheduleWeek::current())->published()->create(['created_by' => $this->manager->id]);

    $response = $this->actingAs($this->manager)->get(route('employee.schedules.index'));

    $response->assertOk();
    $response->assertSee(route('employee.schedules.edit', $schedule), false);
});

test('staff sees no Edit link on the index — view only', function (): void {
    $staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $schedule = Schedule::factory()->forWeek(ScheduleWeek::current())->published()->create(['created_by' => $this->manager->id]);

    $response = $this->actingAs($staff)->get(route('employee.schedules.index'));

    $response->assertOk();
    $response->assertDontSee(route('employee.schedules.edit', $schedule), false);
});

test('the current week is pinned above the paginated list regardless of status filter', function (): void {
    $current = Schedule::factory()->forWeek(ScheduleWeek::current())->published()->create(['created_by' => $this->manager->id]);
    Schedule::factory()->forWeek(ScheduleWeek::current()->next())->create(['created_by' => $this->manager->id]); // draft, sorts above (newest-first)

    $response = $this->actingAs($this->manager)->get(route('employee.schedules.index', ['status' => 'draft']));

    $response->assertOk();
    $response->assertSee('This week');
    $response->assertSee(route('employee.schedules.show', $current), false);
});

test('the current week card offers to create one when none exists yet', function (): void {
    $response = $this->actingAs($this->manager)->get(route('employee.schedules.index'));

    $response->assertOk();
    // Unescaped — the literal template text isn't run through e() the
    // way an interpolated {{ $var }} would be, so the raw response
    // carries a plain apostrophe, not the &#039; assertSee()'s default
    // escaping would search for.
    $response->assertSee("Create this week's schedule", false);
});

test('status filter narrows the paginated table', function (): void {
    Schedule::factory()->forWeek(ScheduleWeek::current())->published()->create(['created_by' => $this->manager->id]);
    Schedule::factory()->forWeek(ScheduleWeek::current()->next())->create(['created_by' => $this->manager->id]); // draft

    $response = $this->actingAs($this->manager)->get(route('employee.schedules.index', ['status' => 'published']));

    $response->assertOk();
    $response->assertViewHas('schedules', function ($schedules): bool {
        return $schedules->every(fn (Schedule $s): bool => $s->status === ScheduleStatus::Published);
    });
});

test('a status=draft filter is silently ignored for a viewer who cannot see drafts', function (): void {
    $staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    Schedule::factory()->forWeek(ScheduleWeek::current())->published()->create(['created_by' => $this->manager->id]);

    $response = $this->actingAs($staff)->get(route('employee.schedules.index', ['status' => 'draft']));

    $response->assertOk();
    $response->assertViewHas('schedules', fn ($schedules) => $schedules->every(
        fn (Schedule $s): bool => $s->status === ScheduleStatus::Published
    ));
});

// Two separate tests, not one combined "super admin sees it, manager
// doesn't" test — Modules\Core\Support\DeletedRecordsVisibility is a
// per-request-lifetime singleton the container doesn't reset between
// two ->get() calls inside the same test method, so a first activated
// request would leak "activated" into a second, unrelated request and
// produce a false pass/fail unrelated to the actual authorization
// logic. Each test method gets a fresh container.
test('super admin sees a deleted schedule with the toggle on', function (): void {
    $schedule = Schedule::factory()->forWeek(ScheduleWeek::current()->previous()->previous())->create(['created_by' => $this->manager->id]);
    $schedule->deleteWithReason('test');

    $response = $this->actingAs($this->superAdmin)->get(route('employee.schedules.index', ['with_deleted' => 1]));

    $response->assertOk();
    $response->assertViewHas('schedules', fn ($schedules) => $schedules->contains('id', $schedule->id));
});

test('a manager cannot toggle deleted schedules into view — the param is silently stripped', function (): void {
    $schedule = Schedule::factory()->forWeek(ScheduleWeek::current()->previous()->previous())->create(['created_by' => $this->manager->id]);
    $schedule->deleteWithReason('test');

    $response = $this->actingAs($this->manager)->get(route('employee.schedules.index', ['with_deleted' => 1]));

    $response->assertOk();
    $response->assertViewHas('schedules', fn ($schedules) => ! $schedules->contains('id', $schedule->id));
});
