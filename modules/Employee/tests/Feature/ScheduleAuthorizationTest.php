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
    $this->staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $this->manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $this->admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);
});

test('staff cannot see a draft week in the index at all', function (): void {
    $draft = Schedule::factory()->forWeek(ScheduleWeek::current())->create(['created_by' => $this->manager->id]);

    $response = $this->actingAs($this->staff)->get(route('employee.schedules.index'));

    $response->assertOk();
    // The plain "this week" calendar label itself is expected chrome —
    // Phase 5's pinned "this week" card always names the current week
    // regardless of whether a visible schedule exists for it, the same
    // way a paper calendar names the week without implying anything
    // about a schedule. What must stay invisible is any trace of the
    // draft schedule itself — no link to it, no shift count for it.
    $response->assertDontSee(route('employee.schedules.show', $draft), false);
    $response->assertDontSee('Draft');
});

test('staff get 403 visiting a draft schedule\'s show route directly', function (): void {
    $draft = Schedule::factory()->forWeek(ScheduleWeek::current())->create(['created_by' => $this->manager->id]);

    $this->actingAs($this->staff)->get(route('employee.schedules.show', $draft))->assertForbidden();
});

test('staff can view a published week', function (): void {
    $published = Schedule::factory()->forWeek(ScheduleWeek::current())->published()->create(['created_by' => $this->manager->id]);

    $this->actingAs($this->staff)->get(route('employee.schedules.show', $published))->assertOk();
});

test('staff cannot create, edit, or delete a schedule', function (): void {
    $schedule = Schedule::factory()->forWeek(ScheduleWeek::current())->published()->create(['created_by' => $this->manager->id]);

    $this->actingAs($this->staff)->get(route('employee.schedules.create'))->assertForbidden();
    $this->actingAs($this->staff)->get(route('employee.schedules.edit', $schedule))->assertForbidden();
    $this->actingAs($this->staff)->delete(route('employee.schedules.destroy', $schedule), ['reason' => 'test'])->assertForbidden();
});

test('manager can create, edit, and publish a schedule', function (): void {
    $week = ScheduleWeek::current()->next()->next();

    $this->actingAs($this->manager)
        ->post(route('employee.schedules.store'), ['week_start_date' => $week->startDate->toDateString()])
        ->assertRedirect();

    $schedule = Schedule::query()->where('week_start_date', $week->startDate->toDateString())->firstOrFail();

    $this->actingAs($this->manager)->get(route('employee.schedules.edit', $schedule))->assertOk();
    $this->actingAs($this->manager)->post(route('employee.schedules.publish', $schedule))->assertRedirect();

    expect($schedule->fresh()->status)->toBe(ScheduleStatus::Published);
});

test('manager cannot delete a schedule — admin+ only', function (): void {
    $schedule = Schedule::factory()->forWeek(ScheduleWeek::current())->create(['created_by' => $this->manager->id]);

    $this->actingAs($this->manager)
        ->delete(route('employee.schedules.destroy', $schedule), ['reason' => 'test'])
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->delete(route('employee.schedules.destroy', $schedule), ['reason' => 'test'])
        ->assertRedirect();

    expect($schedule->fresh()->trashed())->toBeTrue();
});

test('admin can edit a past week and a manager cannot', function (): void {
    $pastWeek = ScheduleWeek::for(now()->subWeeks(3));
    $schedule = Schedule::factory()->forWeek($pastWeek)->create(['created_by' => $this->admin->id]);

    $this->actingAs($this->manager)->get(route('employee.schedules.edit', $schedule))->assertForbidden();
    $this->actingAs($this->admin)->get(route('employee.schedules.edit', $schedule))->assertOk();
});

test('a guest is redirected to login', function (): void {
    $this->get(route('employee.schedules.index'))->assertRedirect(route('login'));
});
