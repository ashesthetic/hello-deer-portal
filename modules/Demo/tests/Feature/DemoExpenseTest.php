<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Exceptions\MissingDeletionReasonException;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;
use Modules\Core\Support\DeletedRecordsVisibility;
use Modules\Core\ValueObjects\Money;
use Modules\Demo\Models\DemoExpense;

/**
 * The "prove it" walkthrough end to end, over real HTTP routes — see
 * .claude/rules/soft-deletes.md and docs/adr/0005-soft-delete-and-
 * visibility.md.
 */
beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $this->superAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);
});

test('a bare delete on a Financial-tier expense throws, deleteWithReason() cascades to line items', function (): void {
    $expense = DemoExpense::factory()->for($this->store)->create();
    $lineItem = $expense->lineItems()->create([
        'store_id' => $this->store->id,
        'description' => 'Fuel delivery',
        'amount_cents' => Money::fromCents(12_345),
    ]);

    expect(fn () => $expense->delete())->toThrow(MissingDeletionReasonException::class);

    $expense->deleteWithReason('Duplicate entry, vendor refunded in cash');

    expect($expense->fresh()->trashed())->toBeTrue()
        ->and($lineItem->fresh()->trashed())->toBeTrue();

    $expenseAudit = $expense->audits()->where('event', 'deleted')->latest('id')->first();
    $lineItemAudit = $lineItem->audits()->where('event', 'deleted')->latest('id')->first();

    expect($lineItemAudit->correlation_id)->toBe($expenseAudit->correlation_id)
        ->and($lineItemAudit->reason)->toBe('Duplicate entry, vendor refunded in cash');
});

test('destroy() over HTTP requires a reason, and a manager cannot see the deleted expense afterward', function (): void {
    $expense = DemoExpense::factory()->for($this->store)->create();

    $this->actingAs($this->manager)
        ->delete(route('demo.expenses.destroy', $expense), [])
        ->assertSessionHasErrors('reason');

    expect($expense->fresh()->trashed())->toBeFalse();

    $this->actingAs($this->manager)
        ->delete(route('demo.expenses.destroy', $expense), ['reason' => 'No longer needed'])
        ->assertRedirect(route('demo.expenses.index'));

    $this->actingAs($this->manager)
        ->get(route('demo.expenses.index'))
        ->assertDontSee($expense->vendor_name);

    // Even with the flag on the URL, a manager sees exactly the same
    // thing — no 403, just silently ignored.
    $this->actingAs($this->manager)
        ->get(route('demo.expenses.index').'?with_deleted=1')
        ->assertOk()
        ->assertDontSee($expense->vendor_name);
});

test('a super_admin with ?with_deleted=1 sees the deleted expense, restore brings back its line items', function (): void {
    $expense = DemoExpense::factory()->for($this->store)->create(['vendor_name' => 'Acme Fuel Co']);
    $lineItem = $expense->lineItems()->create([
        'store_id' => $this->store->id,
        'description' => 'Fuel delivery',
        'amount_cents' => Money::fromCents(12_345),
    ]);

    $expense->deleteWithReason('Test deletion');

    $this->actingAs($this->superAdmin)
        ->get(route('demo.expenses.index').'?with_deleted=1')
        ->assertOk()
        ->assertSee('Acme Fuel Co')
        ->assertSee('Deleted');

    $this->actingAs($this->superAdmin)
        ->post(route('demo.expenses.restore', $expense))
        ->assertRedirect(route('demo.expenses.index'));

    expect($expense->fresh()->trashed())->toBeFalse()
        ->and($lineItem->fresh()->trashed())->toBeFalse();
});

test('an aggregate query is identical whether or not the visibility flag is active in the same request', function (): void {
    DemoExpense::factory()->for($this->store)->create(['amount_cents' => Money::fromCents(1_000)]);
    $toDelete = DemoExpense::factory()->for($this->store)->create(['amount_cents' => Money::fromCents(2_000)]);
    $toDelete->deleteWithReason('Removed for the report-immunity test');

    // Never calls withDeletedIfRequested() — structurally unaffected by
    // the flag, not merely by convention. Simulate the flag being active
    // for this request by activating the singleton directly, the same
    // way the middleware would.
    app(DeletedRecordsVisibility::class)->activate();

    expect((int) DemoExpense::query()->sum('amount_cents'))->toBe(1_000);
});

test('viewing deleted records is itself an audited, sensitive read', function (): void {
    $auditCountBefore = Audit::query()->where('event', 'deleted_records_visibility_activated')->count();

    $this->actingAs($this->superAdmin)->get(route('demo.expenses.index').'?with_deleted=1');

    expect(Audit::query()->where('event', 'deleted_records_visibility_activated')->count())
        ->toBe($auditCountBefore + 1);
});
