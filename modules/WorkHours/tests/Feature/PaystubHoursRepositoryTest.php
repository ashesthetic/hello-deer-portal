<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\WorkHours\Contracts\PaystubHoursReader;
use Modules\WorkHours\Enums\WorkHourSource;
use Modules\WorkHours\Models\WorkHour;
use Modules\WorkHours\Repositories\PaystubHoursRepository;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->actingAs(User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]));
    $this->employee = User::factory()->create(['store_id' => $this->store->id]);
    $this->reader = app(PaystubHoursReader::class);
});

test('the contract resolves to the repository', function (): void {
    expect($this->reader)->toBeInstanceOf(PaystubHoursRepository::class);
});

test('totalWorkedMinutesForUserBetween() sums only rows inside the period, inclusive of both ends', function (): void {
    WorkHour::factory()->for($this->employee)->create(['work_date' => '2026-02-28', 'worked_minutes' => 480]); // just before
    WorkHour::factory()->for($this->employee)->create(['work_date' => '2026-03-01', 'worked_minutes' => 480]); // period start
    WorkHour::factory()->for($this->employee)->create(['work_date' => '2026-03-10', 'worked_minutes' => 300]); // inside
    WorkHour::factory()->for($this->employee)->create(['work_date' => '2026-03-15', 'worked_minutes' => 480]); // period end
    WorkHour::factory()->for($this->employee)->create(['work_date' => '2026-03-16', 'worked_minutes' => 480]); // just after

    $total = $this->reader->totalWorkedMinutesForUserBetween(
        $this->employee->id,
        CarbonImmutable::parse('2026-03-01'),
        CarbonImmutable::parse('2026-03-15'),
    );

    expect($total)->toBe(480 + 300 + 480);
});

test('totalWorkedMinutesForUserBetween() is 0, not null, when nothing is found', function (): void {
    expect($this->reader->totalWorkedMinutesForUserBetween(
        $this->employee->id,
        CarbonImmutable::parse('2026-03-01'),
        CarbonImmutable::parse('2026-03-15'),
    ))->toBe(0);
});

test('totalWorkedMinutesForUserBetween() never sums a different employee\'s hours', function (): void {
    $otherEmployee = User::factory()->create(['store_id' => $this->store->id]);
    WorkHour::factory()->for($otherEmployee)->create(['work_date' => '2026-03-10', 'worked_minutes' => 999]);
    WorkHour::factory()->for($this->employee)->create(['work_date' => '2026-03-10', 'worked_minutes' => 300]);

    expect($this->reader->totalWorkedMinutesForUserBetween(
        $this->employee->id,
        CarbonImmutable::parse('2026-03-01'),
        CarbonImmutable::parse('2026-03-15'),
    ))->toBe(300);
});

/**
 * The exact case the Phase 5 brief asks for: a shift starting the 15th
 * at 10pm and ending the 16th at 6am belongs entirely to the 1st-15th
 * period, not split or double-counted, and not attributed to the
 * 16th-end period at all. No special handling is needed to prove this
 * — WorkHour.work_date already encodes "belongs to its start date"
 * upstream (see PaystubHoursReader's own docblock); this test exists
 * to prove the *contract's query*, not a new attribution rule, honours
 * it at the period boundary specifically.
 */
test('an overnight shift starting the 15th at 10pm belongs entirely to the 1st-15th period, never the 16th-end one', function (): void {
    WorkHour::factory()->for($this->employee)->create([
        'work_date' => '2026-03-15', // the shift's start date — where an overnight shift is attributed
        'worked_minutes' => 480, // 10pm -> 6am, 8 hours
    ]);

    $firstHalf = $this->reader->totalWorkedMinutesForUserBetween(
        $this->employee->id,
        CarbonImmutable::parse('2026-03-01'),
        CarbonImmutable::parse('2026-03-15'),
    );

    $secondHalf = $this->reader->totalWorkedMinutesForUserBetween(
        $this->employee->id,
        CarbonImmutable::parse('2026-03-16'),
        CarbonImmutable::parse('2026-03-31'),
    );

    expect($firstHalf)->toBe(480)
        ->and($secondHalf)->toBe(0);
});

test('userIdsWithHoursBetween() returns every distinct employee with hours in the period, and nobody else', function (): void {
    $otherEmployee = User::factory()->create(['store_id' => $this->store->id]);
    $unrelatedEmployee = User::factory()->create(['store_id' => $this->store->id]);

    WorkHour::factory()->for($this->employee)->create(['work_date' => '2026-03-05']);
    WorkHour::factory()->for($this->employee)->create(['work_date' => '2026-03-10']); // same employee, second row
    WorkHour::factory()->for($otherEmployee)->create(['work_date' => '2026-03-12']);
    WorkHour::factory()->for($unrelatedEmployee)->create(['work_date' => '2026-04-01']); // outside the period

    $ids = $this->reader->userIdsWithHoursBetween(
        CarbonImmutable::parse('2026-03-01'),
        CarbonImmutable::parse('2026-03-15'),
    );

    expect($ids)->toHaveCount(2)
        ->and($ids)->toContain($this->employee->id)
        ->and($ids)->toContain($otherEmployee->id)
        ->and($ids)->not->toContain($unrelatedEmployee->id);
});

test('sourceRowsForUserBetween() returns provenance rows matching PaystubHourSource\'s own snapshot shape', function (): void {
    $row = WorkHour::factory()->for($this->employee)->create([
        'work_date' => '2026-03-10',
        'worked_minutes' => 300,
        'source' => WorkHourSource::Manual,
    ]);

    $sources = $this->reader->sourceRowsForUserBetween(
        $this->employee->id,
        CarbonImmutable::parse('2026-03-01'),
        CarbonImmutable::parse('2026-03-15'),
    );

    expect($sources)->toBe([
        ['work_hour_id' => $row->id, 'work_date' => '2026-03-10', 'worked_minutes' => 300],
    ]);
});

test('sourceRowsForUserBetween() is an empty list, not null, when nothing is found', function (): void {
    expect($this->reader->sourceRowsForUserBetween(
        $this->employee->id,
        CarbonImmutable::parse('2026-03-01'),
        CarbonImmutable::parse('2026-03-15'),
    ))->toBe([]);
});
