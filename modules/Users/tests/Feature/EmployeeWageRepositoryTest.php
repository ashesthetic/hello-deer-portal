<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\Money;
use Modules\Users\Contracts\EmployeeWageReader;
use Modules\Users\Models\EmployeeConfidential;
use Modules\Users\Repositories\EmployeeWageRepository;

beforeEach(function (): void {
    $this->reader = app(EmployeeWageReader::class);
});

test('the contract resolves to the repository', function (): void {
    expect($this->reader)->toBeInstanceOf(EmployeeWageRepository::class);
});

test('hourlyWageCentsFor() returns the exact stored cents figure', function (): void {
    $store = Store::factory()->create();
    $employee = User::factory()->create(['store_id' => $store->id]);
    EmployeeConfidential::factory()->for($employee)->create(['hourly_wage_cents' => Money::fromCents(1_875)]);

    expect($this->reader->hourlyWageCentsFor($employee->id))->toBe(1_875);
});

test('hourlyWageCentsFor() is null, not zero, when the employee has no confidential row at all', function (): void {
    $store = Store::factory()->create();
    $employee = User::factory()->create(['store_id' => $store->id]);

    expect($this->reader->hourlyWageCentsFor($employee->id))->toBeNull();
});

test('hourlyWageCentsFor() is null for an employee id that does not exist', function (): void {
    expect($this->reader->hourlyWageCentsFor(999_999))->toBeNull();
});
