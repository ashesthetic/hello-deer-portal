<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\Money;
use Modules\Paystubs\Models\PayrollRateTable;
use Modules\Paystubs\Models\Paystub;
use Modules\Paystubs\ValueObjects\PayrollRateTable as CalculationRateTable;
use Modules\Users\Models\EmployeeConfidential;
use Modules\WorkHours\Models\WorkHour;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id, 'is_active' => false]);
    $this->staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id, 'is_active' => false]);
    $this->employee = User::factory()->create(['store_id' => $this->store->id, 'is_active' => true]);

    EmployeeConfidential::factory()->for($this->employee)->create(['hourly_wage_cents' => Money::fromCents(1_500)]);
    PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants());
    WorkHour::factory()->for($this->employee)->create([
        'created_by' => $this->admin->id,
        'work_date' => '2026-03-05',
        'worked_minutes' => 480,
    ]);

    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-04-10 12:00:00', config('core.timezone')));
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

test('an admin can walk the full generate flow: index -> preview -> confirm -> result', function (): void {
    $this->actingAs($this->admin)
        ->get(route('paystubs.generate.index'))
        ->assertOk()
        ->assertSee('2026-03-22'); // route() URL for that pay date's preview link appears

    $this->actingAs($this->admin)
        ->get(route('paystubs.generate.preview', ['payDate' => '2026-03-22']))
        ->assertOk()
        ->assertSee($this->employee->name)
        ->assertSee('$120.00'); // regular pay: 8h @ $15.00

    $this->actingAs($this->admin)
        ->post(route('paystubs.generate.confirm', ['payDate' => '2026-03-22']))
        ->assertRedirect(route('paystubs.generate.result', ['payDate' => '2026-03-22']));

    expect(Paystub::query()->where('pay_date', '2026-03-22')->count())->toBe(1);

    $this->actingAs($this->admin)
        ->get(route('paystubs.generate.result', ['payDate' => '2026-03-22']))
        ->assertOk()
        ->assertSee($this->employee->name);
});

test('staff cannot access any part of the generate flow', function (): void {
    $this->actingAs($this->staff)->get(route('paystubs.generate.index'))->assertForbidden();
    $this->actingAs($this->staff)->get(route('paystubs.generate.preview', ['payDate' => '2026-03-22']))->assertForbidden();
    $this->actingAs($this->staff)->post(route('paystubs.generate.confirm', ['payDate' => '2026-03-22']))->assertForbidden();
});

test('confirming a pay date with nothing eligible redirects back with an error, not a broken result page', function (): void {
    Paystub::query()->create([
        'store_id' => $this->store->id,
        'user_id' => $this->employee->id,
        'pay_date' => '2026-03-22',
        'period_start' => '2026-03-01',
        'period_end' => '2026-03-15',
        'tax_year' => 2026,
        'period_number' => 4,
        'employee_display_name_snapshot' => $this->employee->name,
        'hourly_wage_cents_snapshot' => Money::fromCents(1_500),
        'worked_minutes_snapshot' => 480,
        'regular_pay_cents' => Money::fromCents(12_000),
        'vacation_pay_cents' => Money::fromCents(0),
        'gross_pay_cents' => Money::fromCents(12_000),
        'cpp1_cents' => Money::fromCents(0),
        'cpp2_cents' => Money::fromCents(0),
        'ei_cents' => Money::fromCents(0),
        'federal_tax_cents' => Money::fromCents(0),
        'provincial_tax_cents' => Money::fromCents(0),
        'ytd_gross_cents' => Money::fromCents(12_000),
        'ytd_cpp1_cents' => Money::fromCents(0),
        'ytd_cpp2_cents' => Money::fromCents(0),
        'ytd_ei_cents' => Money::fromCents(0),
        'ytd_federal_tax_cents' => Money::fromCents(0),
        'ytd_provincial_tax_cents' => Money::fromCents(0),
        'generated_at' => now(),
        'generated_by' => $this->admin->id,
    ]); // already generated — the only eligible employee is now excluded from the preview

    $this->actingAs($this->admin)
        ->post(route('paystubs.generate.confirm', ['payDate' => '2026-03-22']))
        ->assertRedirect(route('paystubs.generate.index'))
        ->assertSessionHas('error');

    expect(Paystub::query()->where('pay_date', '2026-03-22')->count())->toBe(1); // unchanged
});

test('previewing a pay date with no rate table redirects with an error instead of a 500', function (): void {
    PayrollRateTable::query()->first()->deleteWithReason('test: no rate table for this tax year');

    $this->actingAs($this->admin)
        ->get(route('paystubs.generate.preview', ['payDate' => '2026-03-22']))
        ->assertRedirect(route('paystubs.generate.index'))
        ->assertSessionHas('error');
});
