<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\QueryException;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\Money;
use Modules\Paystubs\Models\PayrollRateTable;
use Modules\Paystubs\Models\Paystub;
use Modules\Paystubs\Services\PaystubWriter;
use Modules\Paystubs\ValueObjects\PayrollRateTable as CalculationRateTable;

/**
 * The test the Phase 4 brief explicitly asks for: a plain unique index
 * would block reissue after a void, since a soft-deleted row still
 * occupies the (user_id, pay_date, tax_year) slot under MySQL/SQLite's
 * usual uniqueness semantics. paystubs_employee_period_unique's
 * shadow-column technique (this table's own migration) exists
 * specifically so this works.
 */
beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);
    $this->employee = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants());
    $this->writer = new PaystubWriter;
});

/**
 * Deliberately a separate, identically-shaped helper rather than
 * reusing PaystubPersistenceTest.php's paystubAttributes() — two test
 * files declaring the same global function name would fatal the
 * moment both load in the same test run.
 *
 * @return array<string, mixed>
 */
function reissueTestPaystubAttributes(Store $store, User $employee, User $generatedBy, array $overrides = []): array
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

test('voiding a paystub and reissuing a replacement for the same employee/pay-date/tax-year succeeds', function (): void {
    $original = $this->writer->write(reissueTestPaystubAttributes($this->store, $this->employee, $this->admin));

    $replacement = $this->writer->reissue(
        $original,
        'Hourly wage snapshot was wrong — corrected and reissued',
        reissueTestPaystubAttributes($this->store, $this->employee, $this->admin, [
            'reissue_of_paystub_id' => $original->id,
            'hourly_wage_cents_snapshot' => Money::fromCents(1_600), // the actual correction
        ]),
    );

    expect($original->fresh()->trashed())->toBeTrue()
        ->and($replacement->exists)->toBeTrue()
        ->and($replacement->trashed())->toBeFalse()
        ->and($replacement->reissue_of_paystub_id)->toBe($original->id)
        ->and($replacement->hourly_wage_cents_snapshot->cents())->toBe(1_600)
        ->and($original->fresh()->reissuedBy->id)->toBe($replacement->id);

    // Only one *active* paystub occupies the slot — the voided one
    // doesn't count, and doesn't show up in a plain query either.
    expect(Paystub::query()->where('user_id', $this->employee->id)->count())->toBe(1);
});

test('two voided paystubs for the same employee/pay-date/tax-year can coexist — the unique constraint only binds active rows', function (): void {
    $first = $this->writer->write(reissueTestPaystubAttributes($this->store, $this->employee, $this->admin));

    $second = $this->writer->reissue(
        $first,
        'First correction',
        reissueTestPaystubAttributes($this->store, $this->employee, $this->admin, ['reissue_of_paystub_id' => $first->id]),
    );

    $third = $this->writer->reissue(
        $second,
        'Second correction, same slot reissued again',
        reissueTestPaystubAttributes($this->store, $this->employee, $this->admin, ['reissue_of_paystub_id' => $second->id]),
    );

    expect($first->fresh()->trashed())->toBeTrue()
        ->and($second->fresh()->trashed())->toBeTrue()
        ->and($third->fresh()->trashed())->toBeFalse()
        ->and(Paystub::withTrashed()->where('user_id', $this->employee->id)->count())->toBe(3)
        ->and(Paystub::query()->where('user_id', $this->employee->id)->count())->toBe(1);
});

test('reissue fails atomically — a failure building the replacement leaves the original un-voided', function (): void {
    $original = $this->writer->write(reissueTestPaystubAttributes($this->store, $this->employee, $this->admin));

    // A second *active* paystub already occupies a different pay date
    // for this employee; force the "replacement" to collide with a
    // third employee's slot instead by reusing a pay_date/tax_year
    // that's already active for a DIFFERENT still-active row, proving
    // the void rolls back when the write half of the transaction fails.
    $otherPaystub = $this->writer->write(reissueTestPaystubAttributes(
        $this->store,
        $this->employee,
        $this->admin,
        ['pay_date' => '2026-04-07', 'period_start' => '2026-03-16', 'period_end' => '2026-03-31', 'period_number' => 5],
    ));

    expect(fn () => $this->writer->reissue(
        $original,
        'Attempting an invalid reissue',
        reissueTestPaystubAttributes($this->store, $this->employee, $this->admin, [
            // Collides with $otherPaystub, which is still active.
            'pay_date' => '2026-04-07',
            'period_start' => '2026-03-16',
            'period_end' => '2026-03-31',
            'period_number' => 5,
            'reissue_of_paystub_id' => $original->id,
        ]),
    ))->toThrow(QueryException::class);

    expect($original->fresh()->trashed())->toBeFalse()
        ->and(Paystub::query()->where('user_id', $this->employee->id)->count())->toBe(2);
});
