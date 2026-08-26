<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Users\Contracts\ActiveEmployeeReader;
use Modules\Users\Enums\EmploymentStatus;
use Modules\Users\Repositories\ActiveEmployeeRepository;

beforeEach(function (): void {
    $this->reader = app(ActiveEmployeeReader::class);
});

test('the contract resolves to the real repository', function (): void {
    expect($this->reader)->toBeInstanceOf(ActiveEmployeeRepository::class);
});

test('active() returns only employees that are both is_active and status Active', function (): void {
    $active = User::factory()->role(Role::Staff)->create(['is_active' => true, 'status' => EmploymentStatus::Active]);
    $loggedOut = User::factory()->role(Role::Staff)->create(['is_active' => false, 'status' => EmploymentStatus::Active]);
    $onLeave = User::factory()->role(Role::Staff)->create(['is_active' => true, 'status' => EmploymentStatus::OnLeave]);
    $terminated = User::factory()->role(Role::Staff)->create(['is_active' => false, 'status' => EmploymentStatus::Terminated]);

    $ids = $this->reader->active()->pluck('id');

    expect($ids)->toContain($active->id)
        ->not->toContain($loggedOut->id)
        ->not->toContain($onLeave->id)
        ->not->toContain($terminated->id);
});

test('isActive() matches the same is_active AND status===Active definition active() uses', function (): void {
    $active = User::factory()->role(Role::Staff)->create(['is_active' => true, 'status' => EmploymentStatus::Active]);
    $onLeave = User::factory()->role(Role::Staff)->create(['is_active' => true, 'status' => EmploymentStatus::OnLeave]);

    expect($this->reader->isActive($active->id))->toBeTrue()
        ->and($this->reader->isActive($onLeave->id))->toBeFalse()
        ->and($this->reader->isActive(999999))->toBeFalse();
});

test('findMany() returns a deactivated employee — never silently drops them', function (): void {
    $deactivated = User::factory()->role(Role::Staff)->create(['is_active' => false]);

    $found = $this->reader->findMany([$deactivated->id]);

    expect($found->pluck('id'))->toContain($deactivated->id);
});

test('findMany() returns a soft-deleted employee too — an already-scheduled shift must never null-name crash', function (): void {
    $employee = User::factory()->role(Role::Staff)->create();
    $employee->deleteWithReason('Test deletion.');

    $found = $this->reader->findMany([$employee->id]);

    expect($found->pluck('id'))->toContain($employee->id);
});

test('findMany() with an empty list returns an empty collection, not every user', function (): void {
    User::factory()->role(Role::Staff)->create();

    expect($this->reader->findMany([]))->toBeEmpty();
});
