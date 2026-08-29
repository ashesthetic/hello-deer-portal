<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\Money;
use Modules\Paystubs\Models\Paystub;
use Modules\Users\Models\EmployeeConfidential;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id, 'is_active' => false]);
    $this->staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id, 'is_active' => false]);
    $this->employee = User::factory()->create(['store_id' => $this->store->id]);
    EmployeeConfidential::factory()->for($this->employee)->create(['sin_number' => '046454286']);

    $this->paystub = Paystub::query()->create([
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
});

test('an admin can list all paystubs', function (): void {
    $this->actingAs($this->admin)
        ->get(route('paystubs.index'))
        ->assertOk()
        ->assertSee($this->employee->name)
        ->assertSee('$120.00');
});

test('filtering by employee narrows the list', function (): void {
    $other = User::factory()->create(['store_id' => $this->store->id]);

    $this->actingAs($this->admin)
        ->get(route('paystubs.index', ['user_id' => $other->id]))
        ->assertOk()
        ->assertDontSee('$120.00');
});

test('staff cannot list or view paystubs', function (): void {
    $this->actingAs($this->staff)->get(route('paystubs.index'))->assertForbidden();
    $this->actingAs($this->staff)->get(route('paystubs.show', ['paystub' => $this->paystub->id]))->assertForbidden();
});

test('the detail page shows the document with a masked SIN, never the real one', function (): void {
    $this->actingAs($this->admin)
        ->get(route('paystubs.show', ['paystub' => $this->paystub->id]))
        ->assertOk()
        ->assertSee($this->employee->name)
        ->assertSee('$120.00')
        ->assertSee('•••-•••-286')
        ->assertDontSee('046454286');
});

test('voiding requires a reason and actually soft-deletes the paystub', function (): void {
    $this->actingAs($this->admin)
        ->post(route('paystubs.void', ['paystub' => $this->paystub->id]), [])
        ->assertSessionHasErrors('reason');

    expect($this->paystub->fresh()->trashed())->toBeFalse();

    $this->actingAs($this->admin)
        ->post(route('paystubs.void', ['paystub' => $this->paystub->id]), ['reason' => 'Wage was wrong'])
        ->assertRedirect(route('paystubs.show', ['paystub' => $this->paystub->id]));

    expect($this->paystub->fresh()->trashed())->toBeTrue();
});

test('staff cannot void a paystub even with a valid reason', function (): void {
    $this->actingAs($this->staff)
        ->post(route('paystubs.void', ['paystub' => $this->paystub->id]), ['reason' => 'Trying anyway'])
        ->assertForbidden();

    expect($this->paystub->fresh()->trashed())->toBeFalse();
});

test('a voided paystub is hidden from the plain list but still viewable directly', function (): void {
    $this->paystub->deleteWithReason('test');

    $this->actingAs($this->admin)
        ->get(route('paystubs.index'))
        ->assertOk()
        ->assertDontSee('$120.00');

    $this->actingAs($this->admin)
        ->get(route('paystubs.show', ['paystub' => $this->paystub->id]))
        ->assertOk()
        ->assertSee('Deleted');
});
