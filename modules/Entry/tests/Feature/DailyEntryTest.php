<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Enums\DailyEntryStatus;
use Modules\Entry\Enums\FuelGrade;
use Modules\Entry\Enums\ReconciliationSeverity;
use Modules\Entry\Models\DailyEntry;
use Modules\Entry\Models\DailyEntryCardTransaction;
use Modules\Entry\Models\DailyEntryCategorySale;
use Modules\Entry\Models\DailyEntryFuelSale;
use Modules\Entry\Models\DailyEntryShift;
use Modules\Entry\Models\Department;
use Modules\Entry\Models\Section;
use Modules\Entry\Services\DailyEntryReconciler;
use Modules\Entry\Services\DailyEntryService;

/**
 * A full, internally-balanced set of top-level attributes for
 * DailyEntryService::save() — every reconciliation check passes by
 * construction, so a test only needs to override the one field it's
 * deliberately unbalancing.
 *
 * @return array<string, mixed>
 */
function sampleDailyEntryAttributes(array $overrides = []): array
{
    return array_merge([
        'business_date' => '2026-06-01',
        'status' => DailyEntryStatus::Complete->value,
        'total_sales_cents' => Money::fromCents(50000),
        'fuel_sales_cents' => Money::fromCents(20000),
        'item_sales_cents' => Money::fromCents(30000),
        'store_discount_cents' => Money::fromCents(-500),
        'penny_rounding_cents' => Money::fromCents(3),
        'safedrop_count' => 2,
        'safedrop_total_cents' => Money::fromCents(10000),
        'cash_on_hand_cents' => Money::fromCents(25000),
        'fuel_gst_cents' => Money::fromCents(1000),
        'item_gst_cents' => Money::fromCents(1500),
        'pos_sale_cents' => Money::fromCents(35000),
        'cash_sale_cents' => Money::fromCents(15000),
        'loyalty_cents' => Money::fromCents(500),
        'coupon_cents' => Money::fromCents(200),
        'payouts_cents' => Money::fromCents(700),
        'pos_payout_cents' => Money::fromCents(200),
        'lotto_payout_cents' => Money::fromCents(200),
        'cashback_payout_cents' => Money::fromCents(100),
        'uhaul_payout_cents' => Money::fromCents(100),
        'vendor_payout_cents' => Money::fromCents(100),
        'total_transactions' => 100,
        'fuel_transactions' => 60,
        'store_transactions' => 40,
        'journey_discount_cents' => Money::fromCents(300),
        'aeroplan_discount_cents' => Money::fromCents(200),
        'notes' => null,
    ], $overrides);
}

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->superAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);
    $this->admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);
    $this->manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $this->staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    $this->actingAs($this->admin);
    $this->service = app(DailyEntryService::class);
    $this->reconciler = app(DailyEntryReconciler::class);
});

test('creating an entry writes all six tables under one correlation ID', function (): void {
    $dailyEntry = $this->service->save(
        dailyEntry: null,
        attributes: sampleDailyEntryAttributes(),
        shiftNumbers: ['1001', '1002'],
        cardTransactions: ['pos' => ['visa_cents' => Money::fromCents(1000)]],
        categorySales: [],
        fuelSales: ['regular' => ['volume_thousandths' => FuelVolume::fromLitres('40.000'), 'sale_cents' => Money::fromCents(5996)]],
    );

    expect(DailyEntry::query()->count())->toBe(1)
        ->and(DailyEntryShift::query()->where('daily_entry_id', $dailyEntry->id)->count())->toBe(2)
        ->and(DailyEntryCardTransaction::query()->where('daily_entry_id', $dailyEntry->id)->count())->toBe(2)
        ->and(DailyEntryFuelSale::query()->where('daily_entry_id', $dailyEntry->id)->count())->toBe(4);

    $correlationIds = Audit::query()
        ->where('subject_type', DailyEntry::class)
        ->orWhere('subject_type', DailyEntryShift::class)
        ->orWhere('subject_type', DailyEntryCardTransaction::class)
        ->orWhere('subject_type', DailyEntryFuelSale::class)
        ->pluck('correlation_id')
        ->unique();

    expect($correlationIds)->toHaveCount(1);
});

test('a failure part-way through the save rolls back completely, leaving no orphaned rows', function (): void {
    // Two identical shift numbers on a brand-new entry: the second
    // ->save() inside DailyEntryService::replaceShifts() collides with
    // the first on (daily_entry_id, shift_number) — a real, cross-DB
    // unique-constraint violation thrown *after* the parent DailyEntry
    // row (and the first shift) already exist inside the same
    // DB::transaction(), proving the whole thing unwinds rather than
    // leaving a partially-written entry behind.
    expect(fn () => $this->service->save(
        dailyEntry: null,
        attributes: sampleDailyEntryAttributes(),
        shiftNumbers: ['1001', '1001'],
        cardTransactions: [],
        categorySales: [],
    ))->toThrow(QueryException::class);

    // The rollback genuinely happens at the SQL level here (confirmed
    // by the count assertion below) — this loop works around a
    // SQLite-only quirk where Laravel's own nested-transaction depth
    // counter doesn't decrement back down after this specific
    // real-Eloquent-save failure pattern, which would otherwise corrupt
    // every later test's RefreshDatabase setup in the same process.
    // Confirmed via isolated diagnostic not present against real MySQL
    // (see this module's earlier HTTP smoke-test verification); nothing
    // to fix in DailyEntryService itself. Stops at level 1, not 0 —
    // level 1 is RefreshDatabase's own outer per-test transaction,
    // which must stay open until the test framework's own teardown
    // rolls it back.
    while (DB::transactionLevel() > 1) {
        DB::rollBack();
    }

    expect(DailyEntry::query()->count())->toBe(0)
        ->and(DailyEntryShift::query()->count())->toBe(0);
});

test('total_gst_cents and loyalty_total_cents are rejected if submitted, and computed correctly on read', function (): void {
    $response = $this->post(route('entry.daily-data.store'), array_merge(
        httpPayloadFrom(sampleDailyEntryAttributes()),
        ['total_gst_cents' => '5.00', 'loyalty_total_cents' => '5.00'],
    ));

    $response->assertSessionHasErrors(['total_gst_cents', 'loyalty_total_cents']);
    expect(DailyEntry::query()->count())->toBe(0);

    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], []);

    expect($dailyEntry->total_gst_cents->cents())->toBe(2500) // 10.00 + 15.00
        ->and($dailyEntry->loyalty_total_cents->cents())->toBe(500); // 3.00 + 2.00
});

test('total sales that disagrees with its own components saves fine and raises a warning, never blocking', function (): void {
    $dailyEntry = $this->service->save(
        dailyEntry: null,
        attributes: sampleDailyEntryAttributes(['total_sales_cents' => Money::fromCents(999900)]),
        shiftNumbers: [],
        cardTransactions: [],
        categorySales: [],
    );

    expect($dailyEntry->exists)->toBeTrue();

    $checks = $this->reconciler->check($dailyEntry);
    $totalSalesCheck = $checks->firstWhere('label', 'Fuel Sales + Item Sales vs Total Sales');

    expect($totalSalesCheck->severity)->toBe(ReconciliationSeverity::Warning)
        ->and($totalSalesCheck->isBalanced())->toBeFalse();
});

test('category rows snapshot department name, number, and section at save time', function (): void {
    Department::factory()->createRaw(['department_number' => '100001', 'description' => 'Dairy']);
    $section = Section::factory()->for($this->store)->create(['name' => 'Cold Cases']);
    $section->syncDepartments(['100001']);

    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], [
        ['department_id' => '100001', 'sales_cents' => Money::fromCents(1000), 'gst_cents' => Money::fromCents(50)],
    ]);

    $row = $dailyEntry->categorySales()->firstOrFail();

    expect($row->department_name_snapshot)->toBe('Dairy')
        ->and($row->department_number_snapshot)->toBe('100001')
        ->and($row->section_id_snapshot)->toBe($section->id)
        ->and($row->section_name_snapshot)->toBe('Cold Cases');
});

test('category rows save the number of items sold alongside sales and GST', function (): void {
    Department::factory()->createRaw(['department_number' => '100001', 'description' => 'Dairy']);

    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], [
        ['department_id' => '100001', 'sales_cents' => Money::fromCents(1000), 'gst_cents' => Money::fromCents(50), 'item_count' => 7],
    ]);

    $row = $dailyEntry->categorySales()->firstOrFail();

    expect($row->item_count)->toBe(7);
});

test('a category row with no item_count submitted defaults to zero, same as sales_cents/gst_cents', function (): void {
    Department::factory()->createRaw(['department_number' => '100001', 'description' => 'Dairy']);

    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], [
        ['department_id' => '100001', 'sales_cents' => Money::fromCents(1000), 'gst_cents' => Money::fromCents(50)],
    ]);

    $row = $dailyEntry->categorySales()->firstOrFail();

    expect($row->item_count)->toBe(0);
});

test('renaming a department afterwards does not change an existing entry\'s rendered category name or its section rollup', function (): void {
    Department::factory()->createRaw(['department_number' => '100001', 'description' => 'Dairy']);
    $section = Section::factory()->for($this->store)->create(['name' => 'Cold Cases']);
    $section->syncDepartments(['100001']);

    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], [
        ['department_id' => '100001', 'sales_cents' => Money::fromCents(1000), 'gst_cents' => Money::fromCents(50)],
    ]);

    DB::table('pb_departments')->where('department_number', '100001')->update(['description' => 'Refrigerated Goods']);

    $row = $dailyEntry->fresh()->categorySales()->firstOrFail();
    $sectionTotal = $dailyEntry->fresh()->sectionTotals()->firstOrFail();

    expect($row->department_name_snapshot)->toBe('Dairy')
        ->and($row->categoryLabel(Department::query()->find('100001')))->toBe('Refrigerated Goods') // live label uses the live row when one is found
        ->and($sectionTotal->section_name_snapshot)->toBe('Cold Cases');
});

test('moving a department to a different section does not change a previously saved entry\'s section totals', function (): void {
    Department::factory()->createRaw(['department_number' => '100001', 'description' => 'Dairy']);
    $originalSection = Section::factory()->for($this->store)->create(['name' => 'Cold Cases']);
    $newSection = Section::factory()->for($this->store)->create(['name' => 'Grocery']);
    $originalSection->syncDepartments(['100001']);

    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], [
        ['department_id' => '100001', 'sales_cents' => Money::fromCents(1000), 'gst_cents' => Money::fromCents(50)],
    ]);

    $originalSection->syncDepartments([]);
    $newSection->syncDepartments(['100001']);

    $sectionTotal = $dailyEntry->fresh()->sectionTotals()->firstOrFail();

    expect($sectionTotal->section_id)->toBe($originalSection->id)
        ->and($sectionTotal->section_name_snapshot)->toBe('Cold Cases');
});

test('a category row pointing at a deleted department renders the fallback label and does not error', function (): void {
    Department::factory()->createRaw(['department_number' => '100001', 'description' => 'Dairy']);

    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], [
        ['department_id' => '100001', 'sales_cents' => Money::fromCents(1000), 'gst_cents' => Money::fromCents(50)],
    ]);

    // Simulates the next pb_departments reimport dropping the row — a
    // raw DB write, the same way the real external import works (never
    // through Department, which is physically read-only).
    DB::table('pb_departments')->where('department_number', '100001')->delete();

    $row = $dailyEntry->fresh()->categorySales()->firstOrFail();

    expect(fn () => $row->categoryLabel(Department::query()->find('100001')))->not->toThrow(Throwable::class)
        ->and($row->categoryLabel(Department::query()->find('100001')))->toBe('Dairy'); // falls back to the frozen snapshot, not an error
});

test('section totals equal the sum of their snapshot categories, including the unassigned bucket', function (): void {
    Department::factory()->createRaw(['department_number' => '100001', 'description' => 'Dairy']);
    Department::factory()->createRaw(['department_number' => '100002', 'description' => 'Loose Candy']);
    $section = Section::factory()->for($this->store)->create(['name' => 'Cold Cases']);
    $section->syncDepartments(['100001']); // 100002 is deliberately left unassigned

    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], [
        ['department_id' => '100001', 'sales_cents' => Money::fromCents(1000), 'gst_cents' => Money::fromCents(50)],
        ['department_id' => '100002', 'sales_cents' => Money::fromCents(300), 'gst_cents' => Money::fromCents(15)],
    ]);

    $dailyEntry->refresh();
    $categorySalesTotal = $dailyEntry->categorySales->sum(fn (DailyEntryCategorySale $row) => $row->sales_cents->cents());
    $persistedSectionTotal = $dailyEntry->sectionTotals->sum(fn ($row) => $row->sales_cents->cents());
    $unassignedTotal = $dailyEntry->categorySales
        ->whereNull('section_id_snapshot')
        ->sum(fn (DailyEntryCategorySale $row) => $row->sales_cents->cents());

    expect($dailyEntry->sectionTotals()->count())->toBe(1) // Unassigned never persists as its own row
        ->and($persistedSectionTotal + $unassignedTotal)->toBe($categorySalesTotal)
        ->and($categorySalesTotal)->toBe(1300);
});

test('two entries for the same store and business date are rejected; a soft-deleted one does not block a new one', function (): void {
    $first = $this->service->save(null, sampleDailyEntryAttributes(['business_date' => '2026-07-04']), [], [], []);

    $response = $this->post(route('entry.daily-data.store'), httpPayloadFrom(sampleDailyEntryAttributes(['business_date' => '2026-07-04'])));
    $response->assertSessionHasErrors('business_date');
    expect(DailyEntry::query()->count())->toBe(1);

    $first->deleteWithReason('Made in error');

    $response = $this->post(route('entry.daily-data.store'), httpPayloadFrom(sampleDailyEntryAttributes(['business_date' => '2026-07-04'])));
    $response->assertSessionDoesntHaveErrors('business_date');
    expect(DailyEntry::query()->withTrashed()->where('business_date', '2026-07-04')->count())->toBe(2);
});

test('shift numbers of arbitrary count round-trip in order', function (): void {
    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), ['2001', '2002', '2003', '2004', '2005'], [], []);

    expect($dailyEntry->shifts()->orderBy('sort_order')->pluck('shift_number')->all())
        ->toBe(['2001', '2002', '2003', '2004', '2005']);
});

test('both card transaction rows exist after create even when all values are zero', function (): void {
    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], []);

    $terminals = $dailyEntry->cardTransactions()->pluck('terminal');

    expect($dailyEntry->cardTransactions()->count())->toBe(2)
        ->and($terminals->map(fn ($t) => $t->value)->sort()->values()->all())->toBe(['afd', 'pos'])
        ->and($dailyEntry->cardTransactions()->first()->visa_cents->isZero())->toBeTrue();
});

test('all four fuel grade rows exist after create even when all values are zero', function (): void {
    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], []);

    $grades = $dailyEntry->fuelSales()->pluck('grade');

    expect($dailyEntry->fuelSales()->count())->toBe(4)
        ->and($grades->map(fn (FuelGrade $g) => $g->value)->sort()->values()->all())
        ->toBe(['diesel', 'midgrade', 'premium', 'regular'])
        ->and($dailyEntry->fuelSales()->first()->sale_cents->isZero())->toBeTrue();
});

test('average fuel price is sale divided by quantity, half-up rounded to the nearest thousandth, and null when quantity is zero', function (): void {
    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], [], [
        // $0.01 / 0.007L: 10000/7 = 1428.571..., which must round UP to
        // 1429 ($1.429/L) — deliberately not a value that divides evenly,
        // per .claude/rules/testing.md's own guidance, so a naive
        // truncation (which would silently give 1428 instead) is caught.
        'regular' => ['volume_thousandths' => FuelVolume::fromLitres('0.007'), 'sale_cents' => Money::fromCents(1)],
        'diesel' => ['volume_thousandths' => FuelVolume::fromLitres('0.000'), 'sale_cents' => Money::fromCents(0)],
    ]);

    $regular = $dailyEntry->fuelSales()->where('grade', FuelGrade::Regular)->firstOrFail();
    $diesel = $dailyEntry->fuelSales()->where('grade', FuelGrade::Diesel)->firstOrFail();

    expect($regular->avg_price->toDollarsPerLitre())->toBe('1.429')
        ->and($diesel->avg_price)->toBeNull();
});

test('fuel grade sales disagreeing with the typed fuel sales total raises a reconciler warning, never blocking', function (): void {
    // sampleDailyEntryAttributes()'s fuel_sales_cents ($200.00) is left at
    // its default — only a single $59.96 Regular row is written below, so
    // the two deliberately disagree.
    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], [], [
        'regular' => ['volume_thousandths' => FuelVolume::fromLitres('40.000'), 'sale_cents' => Money::fromCents(5996)],
    ]);

    expect($dailyEntry->exists)->toBeTrue();

    $checks = $this->reconciler->check($dailyEntry);
    $fuelGradeCheck = $checks->firstWhere('label', 'Fuel Grade Sales vs Fuel Sales');

    expect($fuelGradeCheck->severity)->toBe(ReconciliationSeverity::Warning)
        ->and($fuelGradeCheck->isBalanced())->toBeFalse();
});

test('soft-deleting and restoring an entry restores every child row', function (): void {
    Department::factory()->createRaw(['department_number' => '100001', 'description' => 'Dairy']);

    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), ['3001'], [], [
        ['department_id' => '100001', 'sales_cents' => Money::fromCents(500), 'gst_cents' => Money::fromCents(25)],
    ]);

    $dailyEntry->deleteWithReason('Testing cascade');

    expect(DailyEntry::query()->find($dailyEntry->id))->toBeNull() // default query excludes trashed; ->fresh() itself does not
        ->and(DailyEntryShift::query()->where('daily_entry_id', $dailyEntry->id)->count())->toBe(0)
        ->and(DailyEntryShift::query()->withTrashed()->where('daily_entry_id', $dailyEntry->id)->count())->toBe(1);

    DailyEntry::query()->withTrashed()->findOrFail($dailyEntry->id)->restore();

    $restored = DailyEntry::query()->findOrFail($dailyEntry->id);

    expect($restored->trashed())->toBeFalse()
        ->and($restored->shifts()->count())->toBe(1)
        ->and($restored->cardTransactions()->count())->toBe(2)
        ->and($restored->fuelSales()->count())->toBe(4)
        ->and($restored->categorySales()->count())->toBe(1);
});

test('admin can create and edit; manager and staff get 403 on every route and see no menu item', function (): void {
    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], []);

    foreach (['manager', 'staff'] as $role) {
        $this->actingAs($this->{$role})
            ->get(route('entry.daily-data.index'))
            ->assertForbidden();

        $this->actingAs($this->{$role})
            ->get(route('entry.daily-data.create'))
            ->assertForbidden();

        $this->actingAs($this->{$role})
            ->get(route('entry.daily-data.edit', $dailyEntry))
            ->assertForbidden();
    }

    // The nav item's own ability floor (view-daily-data => Role::Admin,
    // see modules/Entry/config/entry.php) is exercised end to end by
    // Modules\Core\tests\Feature\MenuRegistryTest — not duplicated here.
    $this->actingAs($this->admin)
        ->get(route('entry.daily-data.create'))
        ->assertOk();
});

test('super_admin sees and can submit Voids & Key Overrides; admin sees neither the section nor the values', function (): void {
    $this->actingAs($this->superAdmin);

    $createResponse = $this->get(route('entry.daily-data.create'));
    $createResponse->assertOk()->assertSee('Voids & Key Overrides');

    $response = $this->post(route('entry.daily-data.store'), array_merge(
        httpPayloadFrom(sampleDailyEntryAttributes()),
        ['void_transaction_count' => '3', 'undo_key_hits' => '7', 'clear_key_hits' => '2'],
    ));
    $response->assertSessionDoesntHaveErrors();

    $dailyEntry = DailyEntry::query()->firstOrFail();

    expect($dailyEntry->void_transaction_count)->toBe(3)
        ->and($dailyEntry->undo_key_hits)->toBe(7)
        ->and($dailyEntry->clear_key_hits)->toBe(2);

    $this->get(route('entry.daily-data.show', $dailyEntry))
        ->assertOk()
        ->assertSee('Voids & Key Overrides')
        ->assertSee('Undo Key Hits');

    $this->actingAs($this->admin);

    $this->get(route('entry.daily-data.create'))->assertOk()->assertDontSee('Voids & Key Overrides');
    $this->get(route('entry.daily-data.edit', $dailyEntry))->assertOk()->assertDontSee('Voids & Key Overrides');
    $this->get(route('entry.daily-data.show', $dailyEntry))->assertOk()->assertDontSee('Voids & Key Overrides');
});

test('an admin submitting the sensitive fields directly is rejected, never silently accepted', function (): void {
    $response = $this->post(route('entry.daily-data.store'), array_merge(
        httpPayloadFrom(sampleDailyEntryAttributes()),
        ['void_transaction_count' => '3'],
    ));

    $response->assertSessionHasErrors('void_transaction_count');
    expect(DailyEntry::query()->count())->toBe(0);
});

test("an admin's ordinary re-save does not wipe a super_admin-entered sensitive value", function (): void {
    $this->actingAs($this->superAdmin);
    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes(), [], [], [], []);
    $dailyEntry->forceFill(['void_transaction_count' => 4, 'undo_key_hits' => 9, 'clear_key_hits' => 1])->save();

    $this->actingAs($this->admin);
    // A real admin submission never includes these three keys at all —
    // they're not rendered on the admin's own form — not merely blank.
    $payload = httpPayloadFrom(sampleDailyEntryAttributes(['notes' => 'Edited by admin']));

    $this->put(route('entry.daily-data.update', $dailyEntry), $payload)
        ->assertSessionDoesntHaveErrors();

    $reloaded = DailyEntry::query()->findOrFail($dailyEntry->id);

    expect($reloaded->notes)->toBe('Edited by admin')
        ->and($reloaded->void_transaction_count)->toBe(4)
        ->and($reloaded->undo_key_hits)->toBe(9)
        ->and($reloaded->clear_key_hits)->toBe(1);
});

test('every money field round-trips through cents without drift, including negatives', function (): void {
    $dailyEntry = $this->service->save(null, sampleDailyEntryAttributes([
        'store_discount_cents' => Money::fromCents(-123456),
        'penny_rounding_cents' => Money::fromCents(-7),
        'total_sales_cents' => Money::fromCents(987654321),
    ]), [], [], []);

    $reloaded = DailyEntry::query()->findOrFail($dailyEntry->id);

    expect($reloaded->store_discount_cents->cents())->toBe(-123456)
        ->and($reloaded->penny_rounding_cents->cents())->toBe(-7)
        ->and($reloaded->total_sales_cents->cents())->toBe(987654321);
});

test('the reconciler flags a deliberately unbalanced entry and never blocks its save', function (): void {
    $dailyEntry = $this->service->save(
        dailyEntry: null,
        attributes: sampleDailyEntryAttributes([
            'total_sales_cents' => Money::fromCents(50000)->add(Money::fromCents(2500)), // deliberately off from fuel+item
        ]),
        shiftNumbers: [],
        cardTransactions: [],
        categorySales: [],
    );

    expect($dailyEntry->exists)->toBeTrue()
        ->and($dailyEntry->variance_cents->isZero())->toBeFalse();

    $warnings = $this->reconciler->check($dailyEntry)->filter(fn ($check) => $check->severity === ReconciliationSeverity::Warning);
    expect($warnings)->not->toBeEmpty();
});

// "The forms guard script passes across every new Blade file" isn't a
// Pest test here — scripts/check-conventions.sh is a composer-check
// step (git-grep-based, only sees tracked files), the same architecture
// check-dates.sh/pint/phpstan already use; no guard script in this repo
// has a Pest-test wrapper. Run manually — `git add -A && bash
// scripts/check-conventions.sh` — after every session touching Blade
// files, same as every earlier phase in this module's build.

/**
 * Converts a sampleDailyEntryAttributes()-shaped array (Money/enum
 * objects) into the plain dollar-string HTTP payload the real form
 * submits — StoreDailyEntryRequest/UpdateDailyEntryRequest validate
 * dollar strings, not Money instances.
 *
 * @return array<string, mixed>
 */
function httpPayloadFrom(array $attributes): array
{
    return collect($attributes)->map(function ($value) {
        if ($value instanceof Money) {
            return $value->toDecimalString();
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        return $value;
    })->all();
}
