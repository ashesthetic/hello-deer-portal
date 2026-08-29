<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\QueryException;
use Modules\Core\Enums\Role;
use Modules\Core\Exceptions\MissingDeletionReasonException;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\Money;
use Modules\Paystubs\Models\PayrollRateTable;
use Modules\Paystubs\Models\Paystub;
use Modules\Paystubs\Services\PaystubWriter;
use Modules\Paystubs\ValueObjects\PayrollRateTable as CalculationRateTable;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);
    $this->employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $this->rateTable = PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants());
    $this->writer = new PaystubWriter;
});

/**
 * Every *_cents value is wrapped in Money::fromCents() explicitly —
 * MoneyCast::set() treats a bare int/float as *dollars*
 * (Money::fromDollars()), not cents, so passing a raw int here would
 * silently multiply every figure by 100.
 *
 * @return array<string, mixed>
 */
function paystubAttributes(Store $store, User $employee, User $generatedBy, array $overrides = []): array
{
    return [
        ...[
            'store_id' => $store->id,
            'user_id' => $employee->id,
            'pay_date' => '2026-03-22',
            'period_start' => '2026-03-01',
            'period_end' => '2026-03-15',
            'tax_year' => 2026,
            'period_number' => 4,
            'employee_display_name_snapshot' => $employee->name,
            'hourly_wage_cents_snapshot' => Money::fromCents(1_500),
            'worked_minutes_snapshot' => 5_955,
            'regular_pay_cents' => Money::fromCents(148_875),
            'vacation_pay_cents' => Money::fromCents(0),
            'gross_pay_cents' => Money::fromCents(148_875),
            'cpp1_cents' => Money::fromCents(7_990),
            'cpp2_cents' => Money::fromCents(0),
            'ei_cents' => Money::fromCents(2_427),
            'federal_tax_cents' => Money::fromCents(0),
            'provincial_tax_cents' => Money::fromCents(0),
            'ytd_gross_cents' => Money::fromCents(148_875),
            'ytd_cpp1_cents' => Money::fromCents(7_990),
            'ytd_cpp2_cents' => Money::fromCents(0),
            'ytd_ei_cents' => Money::fromCents(2_427),
            'ytd_federal_tax_cents' => Money::fromCents(0),
            'ytd_provincial_tax_cents' => Money::fromCents(0),
            'generated_at' => now(),
            'generated_by' => $generatedBy->id,
        ],
        ...$overrides,
    ];
}

test('write() persists a paystub with its hour sources in one transaction', function (): void {
    $paystub = $this->writer->write(
        paystubAttributes($this->store, $this->employee, $this->admin),
        hourSources: [
            ['work_hour_id' => 101, 'work_date_snapshot' => '2026-03-01', 'worked_minutes_snapshot' => 480],
            ['work_hour_id' => 102, 'work_date_snapshot' => '2026-03-02', 'worked_minutes_snapshot' => 480],
        ],
    );

    expect($paystub->exists)->toBeTrue()
        ->and($paystub->hourSources)->toHaveCount(2)
        ->and($paystub->hourSources->first()->store_id)->toBe($this->store->id);
});

test('total_deductions_cents and net_pay_cents are computed accessors, never stored columns', function (): void {
    $paystub = $this->writer->write(paystubAttributes($this->store, $this->employee, $this->admin));

    expect($paystub->getAttributes())->not->toHaveKey('total_deductions_cents')
        ->and($paystub->getAttributes())->not->toHaveKey('net_pay_cents')
        ->and($paystub->total_deductions_cents->cents())->toBe(7_990 + 2_427)
        ->and($paystub->net_pay_cents->cents())->toBe(148_875 - (7_990 + 2_427));
});

test('money, duration, and date columns round-trip through their casts', function (): void {
    $paystub = $this->writer->write(paystubAttributes($this->store, $this->employee, $this->admin))->fresh();

    expect($paystub->hourly_wage_cents_snapshot->cents())->toBe(1_500)
        ->and($paystub->worked_minutes_snapshot->minutes())->toBe(5_955)
        ->and($paystub->pay_date->toDateString())->toBe('2026-03-22')
        ->and($paystub->period_start->toDateString())->toBe('2026-03-01')
        ->and($paystub->period_end->toDateString())->toBe('2026-03-15');
});

test('a second paystub for the same employee, pay date, and tax year is rejected by the unique constraint', function (): void {
    $this->writer->write(paystubAttributes($this->store, $this->employee, $this->admin));

    expect(fn () => $this->writer->write(paystubAttributes($this->store, $this->employee, $this->admin)))
        ->toThrow(QueryException::class);

    expect(Paystub::query()->where('user_id', $this->employee->id)->count())->toBe(1);
});

test('a different employee, or a different pay date, is not blocked by the unique constraint', function (): void {
    $this->writer->write(paystubAttributes($this->store, $this->employee, $this->admin));

    $otherEmployee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $this->writer->write(paystubAttributes($this->store, $otherEmployee, $this->admin));

    $this->writer->write(paystubAttributes($this->store, $this->employee, $this->admin, [
        'pay_date' => '2026-04-07',
        'period_start' => '2026-03-16',
        'period_end' => '2026-03-31',
        'period_number' => 5,
    ]));

    expect(Paystub::query()->count())->toBe(3);
});

test('a bare delete() on a paystub throws — void always requires a reason', function (): void {
    $paystub = $this->writer->write(paystubAttributes($this->store, $this->employee, $this->admin));

    expect(fn () => $paystub->delete())->toThrow(MissingDeletionReasonException::class);
});
