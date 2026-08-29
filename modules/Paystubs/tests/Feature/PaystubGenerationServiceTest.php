<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\Money;
use Modules\Paystubs\Enums\ExclusionReason;
use Modules\Paystubs\Enums\PayDateStatus;
use Modules\Paystubs\Exceptions\MissingRateTableException;
use Modules\Paystubs\Models\PayrollRateTable;
use Modules\Paystubs\Models\Paystub;
use Modules\Paystubs\Services\PaystubGenerationService;
use Modules\Paystubs\ValueObjects\PayrollRateTable as CalculationRateTable;
use Modules\Users\Models\EmployeeConfidential;
use Modules\WorkHours\Models\WorkHour;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    // is_active: false — the admin running Generate isn't presumed to
    // also be an hourly employee; without this every eligibility count
    // in this file would silently include one extra zero-hours
    // "employee" (the admin themself), since ActiveEmployeeReader::active()
    // has no way to distinguish "an operator account" from "a real
    // employee" beyond these two flags.
    $this->admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id, 'is_active' => false]);
    $this->actingAs($this->admin);

    $this->employee = User::factory()->create(['store_id' => $this->store->id, 'is_active' => true]);
    EmployeeConfidential::factory()->for($this->employee)->create(['hourly_wage_cents' => Money::fromCents(1_500)]);

    $this->service = app(PaystubGenerationService::class);

    config(['paystubs.payroll_start_date' => '2026-01-01']);
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-04-10 12:00:00', config('core.timezone')));
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

test('preview() throws when no rate table exists for the tax year', function (): void {
    WorkHour::factory()->for($this->employee)->create(['created_by' => $this->admin->id, 'work_date' => '2026-03-05', 'worked_minutes' => 480]);

    $this->service->preview(CarbonImmutable::parse('2026-03-22'));
})->throws(MissingRateTableException::class);

test('preview() excludes an eligible employee with zero hours, listing the reason', function (): void {
    PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants());
    // $this->employee is active but has no WorkHour rows at all.

    $preview = $this->service->preview(CarbonImmutable::parse('2026-03-22'));

    expect($preview->lines)->toBeEmpty()
        ->and($preview->exclusions)->toHaveCount(1)
        ->and($preview->exclusions[0]->userId)->toBe($this->employee->id)
        ->and($preview->exclusions[0]->reason)->toBe(ExclusionReason::ZeroHours);
});

test('preview() excludes an employee with hours but no wage on file, listing the reason', function (): void {
    PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants());
    $noWageEmployee = User::factory()->create(['store_id' => $this->store->id, 'is_active' => false]);
    WorkHour::factory()->for($noWageEmployee)->create(['created_by' => $this->admin->id, 'work_date' => '2026-03-05', 'worked_minutes' => 480]);

    $preview = $this->service->preview(CarbonImmutable::parse('2026-03-22'));

    $exclusion = collect($preview->exclusions)->firstWhere('userId', $noWageEmployee->id);

    expect($exclusion)->not->toBeNull()
        ->and($exclusion->reason)->toBe(ExclusionReason::MissingWage);
});

test('preview() computes regular pay as worked minutes at the hourly wage, rounded to the cent', function (): void {
    PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants());
    WorkHour::factory()->for($this->employee)->create(['created_by' => $this->admin->id, 'work_date' => '2026-03-05', 'worked_minutes' => 480]); // 8h @ $15.00

    $preview = $this->service->preview(CarbonImmutable::parse('2026-03-22'));

    expect($preview->lines)->toHaveCount(1)
        ->and($preview->lines[0]->workedMinutes)->toBe(480)
        ->and($preview->lines[0]->regularPayCents)->toBe(12_000) // 8h * $15.00 = $120.00
        ->and($preview->lines[0]->result->grossPayCents)->toBe(12_000);
});

test('preview() chains YTD from the employee\'s most recent paystub in the same tax year', function (): void {
    $rates = CalculationRateTable::fromSourceB2026Constants();
    PayrollRateTable::createFromCalculationRateTable($rates);

    // A prior paystub already exists for this employee/tax year.
    Paystub::query()->create([
        'store_id' => $this->store->id,
        'user_id' => $this->employee->id,
        'pay_date' => '2026-03-07',
        'period_start' => '2026-02-16',
        'period_end' => '2026-02-28',
        'tax_year' => 2026,
        'period_number' => 4,
        'employee_display_name_snapshot' => $this->employee->name,
        'hourly_wage_cents_snapshot' => Money::fromCents(1_500),
        'worked_minutes_snapshot' => 480,
        'regular_pay_cents' => Money::fromCents(12_000),
        'vacation_pay_cents' => Money::fromCents(0),
        'gross_pay_cents' => Money::fromCents(12_000),
        'cpp1_cents' => Money::fromCents(500),
        'cpp2_cents' => Money::fromCents(0),
        'ei_cents' => Money::fromCents(200),
        'federal_tax_cents' => Money::fromCents(0),
        'provincial_tax_cents' => Money::fromCents(0),
        'ytd_gross_cents' => Money::fromCents(12_000),
        'ytd_cpp1_cents' => Money::fromCents(500),
        'ytd_cpp2_cents' => Money::fromCents(0),
        'ytd_ei_cents' => Money::fromCents(200),
        'ytd_federal_tax_cents' => Money::fromCents(0),
        'ytd_provincial_tax_cents' => Money::fromCents(0),
        'generated_at' => now(),
        'generated_by' => $this->admin->id,
    ]);

    WorkHour::factory()->for($this->employee)->create(['created_by' => $this->admin->id, 'work_date' => '2026-03-05', 'worked_minutes' => 480]);

    $preview = $this->service->preview(CarbonImmutable::parse('2026-03-22'));

    expect($preview->lines[0]->result->ytdGrossCents)->toBe(12_000 + 12_000)
        ->and($preview->lines[0]->result->ytdCpp1Cents)->toBe(500 + $preview->lines[0]->result->cpp1Cents);
});

test('confirm() recomputes fresh and persists every line in one batch', function (): void {
    PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants());
    WorkHour::factory()->for($this->employee)->create(['created_by' => $this->admin->id, 'work_date' => '2026-03-05', 'worked_minutes' => 480]);

    $created = $this->service->confirm(CarbonImmutable::parse('2026-03-22'));

    expect($created)->toHaveCount(1)
        ->and($created[0]->user_id)->toBe($this->employee->id)
        ->and($created[0]->generated_by)->toBe($this->admin->id)
        ->and(Paystub::query()->where('pay_date', '2026-03-22')->count())->toBe(1);
});

test('voiding a paystub and regenerating through the normal flow links it as a reissue automatically', function (): void {
    PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants());
    WorkHour::factory()->for($this->employee)->create(['created_by' => $this->admin->id, 'work_date' => '2026-03-05', 'worked_minutes' => 480]);

    $original = $this->service->confirm(CarbonImmutable::parse('2026-03-22'))[0];
    $original->deleteWithReason('Wage was wrong — correcting via reissue');

    $preview = $this->service->preview(CarbonImmutable::parse('2026-03-22'));
    expect($preview->lines)->toHaveCount(1)
        ->and($preview->lines[0]->reissueOfPaystubId)->toBe($original->id);

    $replacement = $this->service->confirm(CarbonImmutable::parse('2026-03-22'))[0];

    expect($replacement->reissue_of_paystub_id)->toBe($original->id)
        ->and($original->fresh()->trashed())->toBeTrue()
        ->and($replacement->trashed())->toBeFalse()
        ->and(Paystub::withTrashed()->where('pay_date', '2026-03-22')->count())->toBe(2)
        ->and(Paystub::query()->where('pay_date', '2026-03-22')->count())->toBe(1);
});

test('confirm() never persists an excluded employee', function (): void {
    PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants());
    // $this->employee has no hours — should be excluded, not generated.

    $created = $this->service->confirm(CarbonImmutable::parse('2026-03-22'));

    expect($created)->toBeEmpty()
        ->and(Paystub::query()->count())->toBe(0);
});

test('pendingPayDates() lists a not-started pay date once its period has ended', function (): void {
    WorkHour::factory()->for($this->employee)->create(['created_by' => $this->admin->id, 'work_date' => '2026-03-05', 'worked_minutes' => 480]);
    // "today" is 2026-04-10 — the 22 Mar period (1-15 Mar) has long ended.

    $pending = $this->service->pendingPayDates();
    $match = collect($pending)->first(fn ($p) => $p->payDate->toDateString() === '2026-03-07');

    expect($match)->not->toBeNull()
        ->and($match->status)->toBe(PayDateStatus::NotStarted)
        ->and($match->eligibleCount)->toBe(1)
        ->and($match->generatedCount)->toBe(0);
});

test('pendingPayDates() never lists a pay date whose period has not ended yet', function (): void {
    WorkHour::factory()->for($this->employee)->create(['created_by' => $this->admin->id, 'work_date' => '2026-04-05', 'worked_minutes' => 480]);
    // "today" is 2026-04-10 — the 22 Apr pay date's period (1-15 Apr) hasn't ended.

    $pending = $this->service->pendingPayDates();

    expect(collect($pending)->pluck('payDate')->map->toDateString())->not->toContain('2026-04-22');
});

test('pendingPayDates() reports partial status when some but not all eligible employees are generated', function (): void {
    PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants());
    $secondEmployee = User::factory()->create(['store_id' => $this->store->id, 'is_active' => true]);
    EmployeeConfidential::factory()->for($secondEmployee)->create(['hourly_wage_cents' => Money::fromCents(1_600)]);

    WorkHour::factory()->for($this->employee)->create(['created_by' => $this->admin->id, 'work_date' => '2026-03-05', 'worked_minutes' => 480]);
    WorkHour::factory()->for($secondEmployee)->create(['created_by' => $this->admin->id, 'work_date' => '2026-03-06', 'worked_minutes' => 480]);

    // Generate for the whole pay date first (both employees), then void
    // one back out by deleting it directly to simulate "only one done".
    $created = $this->service->confirm(CarbonImmutable::parse('2026-03-22'));
    expect($created)->toHaveCount(2);

    $created[0]->deleteWithReason('test setup — simulate a partial batch');

    $pending = $this->service->pendingPayDates();
    $match = collect($pending)->first(fn ($p) => $p->payDate->toDateString() === '2026-03-22');

    expect($match)->not->toBeNull()
        ->and($match->status)->toBe(PayDateStatus::Partial)
        ->and($match->eligibleCount)->toBe(2)
        ->and($match->generatedCount)->toBe(1);
});

test('pendingPayDates() never lists a fully complete pay date', function (): void {
    PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants());
    WorkHour::factory()->for($this->employee)->create(['created_by' => $this->admin->id, 'work_date' => '2026-03-05', 'worked_minutes' => 480]);

    $this->service->confirm(CarbonImmutable::parse('2026-03-22'));

    $pending = $this->service->pendingPayDates();

    expect(collect($pending)->pluck('payDate')->map->toDateString())->not->toContain('2026-03-22');
});
