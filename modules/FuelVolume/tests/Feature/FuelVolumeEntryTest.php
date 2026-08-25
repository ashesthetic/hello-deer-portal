<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;
use Modules\Core\Services\BusinessDayResolver;
use Modules\Core\ValueObjects\FuelPrice;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\Core\ValueObjects\ProductHeight;
use Modules\FuelVolume\Contracts\FuelVolumeReader;
use Modules\FuelVolume\Enums\FuelGrade;
use Modules\FuelVolume\Enums\FuelVolumeEntryStatus;
use Modules\FuelVolume\Models\FuelVolumeEntry;
use Modules\FuelVolume\Models\FuelVolumeEntryDelivery;
use Modules\FuelVolume\Models\FuelVolumeEntryGrade;
use Modules\FuelVolume\Services\FuelVolumeCalculator;
use Modules\FuelVolume\Services\FuelVolumeEntryService;

/**
 * A plausible, internally-consistent set of grade values for
 * FuelVolumeEntryService::save()'s $grades parameter — a test only needs
 * to override the one grade/field it's deliberately testing.
 *
 * @return array<string, array<string, string>>
 */
function sampleGrades(array $overrides = []): array
{
    $base = [
        'regular' => ['tc_volume_ml' => '20000.000', 'product_height_mm_tenths' => '200.00', 'price_per_litre_mills' => '1.459'],
        'premium' => ['tc_volume_ml' => '10000.000', 'product_height_mm_tenths' => '100.00', 'price_per_litre_mills' => '1.599'],
        'diesel' => ['tc_volume_ml' => '15000.000', 'product_height_mm_tenths' => '150.00', 'price_per_litre_mills' => '1.549'],
    ];

    foreach ($overrides as $grade => $values) {
        $base[$grade] = array_merge($base[$grade], $values);
    }

    return $base;
}

/**
 * The real form's POST/PUT shape — StoreFuelVolumeEntryRequest/
 * UpdateFuelVolumeEntryRequest validate this directly, unlike
 * FuelVolumeEntryService::save()'s own already-cast-friendly arrays.
 *
 * @return array<string, mixed>
 */
function fuelVolumePayload(array $overrides = []): array
{
    return array_merge([
        'business_date' => '2026-01-01',
        'status' => 'complete',
        'notes' => null,
        'grades' => sampleGrades(),
        'deliveries' => [],
    ], $overrides);
}

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->superAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);
    $this->admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);
    $this->manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $this->staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    $this->actingAs($this->admin);
    $this->service = app(FuelVolumeEntryService::class);
    $this->calculator = app(FuelVolumeCalculator::class);
});

// --- Exactness: no quantity anywhere in this module ever touches a float ---

test('quantity value objects round-trip exact decimals without float drift', function (): void {
    expect(FuelPrice::fromDollarsPerLitre('1.459')->thousandths())->toBe(1459)
        ->and(FuelPrice::fromDollarsPerLitre('1.459')->toDollarsPerLitre())->toBe('1.459')
        ->and(FuelPrice::fromDollarsPerLitre('4.350')->thousandths())->toBe(4350) // exactly the value a naive (int) (4.35 * 1000) float cast risks landing one cent off
        ->and(FuelVolume::fromLitres('12345.678')->thousandths())->toBe(12345678)
        ->and(FuelVolume::fromLitres('12345.678')->toLitres())->toBe('12345.678')
        ->and(ProductHeight::fromCentimetres('179.32')->hundredths())->toBe(17932)
        ->and(ProductHeight::fromCentimetres('0.01')->hundredths())->toBe(1);
});

test('a price of $1.459 per litre round-trips exactly through the full save/reload cycle, never truncated', function (): void {
    $entry = $this->service->save(null, ['business_date' => '2026-01-01', 'status' => 'complete', 'notes' => null], sampleGrades(['regular' => ['price_per_litre_mills' => '1.459']]), []);

    $reloaded = FuelVolumeEntryGrade::query()->where('fuel_volume_entry_id', $entry->id)->where('grade', 'regular')->firstOrFail();

    expect($reloaded->getRawOriginal('price_per_litre_mills'))->toBe(1459)
        ->and($reloaded->price_per_litre_mills->toDollarsPerLitre())->toBe('1.459')
        ->and($reloaded->price_per_litre_mills->format())->toBe('$1.459/L');
});

test('a TC volume of 12345.678 litres round-trips exactly through the full save/reload cycle', function (): void {
    $entry = $this->service->save(null, ['business_date' => '2026-01-02', 'status' => 'complete', 'notes' => null], sampleGrades(['regular' => ['tc_volume_ml' => '12345.678']]), []);

    $reloaded = FuelVolumeEntryGrade::query()->where('fuel_volume_entry_id', $entry->id)->where('grade', 'regular')->firstOrFail();

    expect($reloaded->getRawOriginal('tc_volume_ml'))->toBe(12345678)
        ->and($reloaded->tc_volume_ml->toLitres())->toBe('12345.678');
});

// --- Create/transaction/cascade behaviour ---

test('creating an entry writes the parent and exactly three grade rows in one transaction under one correlation ID', function (): void {
    $entry = $this->service->save(null, ['business_date' => '2026-01-03', 'status' => 'complete', 'notes' => null], sampleGrades(), []);

    expect(FuelVolumeEntry::query()->count())->toBe(1)
        ->and(FuelVolumeEntryGrade::query()->where('fuel_volume_entry_id', $entry->id)->count())->toBe(3);

    $correlationIds = Audit::query()
        ->where('subject_type', FuelVolumeEntry::class)
        ->orWhere('subject_type', FuelVolumeEntryGrade::class)
        ->pluck('correlation_id')
        ->unique();

    expect($correlationIds)->toHaveCount(1);
});

test('a failure part-way through the save rolls back completely, leaving no orphaned rows', function (): void {
    $this->service->save(null, ['business_date' => '2026-01-05', 'status' => 'complete', 'notes' => null], sampleGrades(), []);

    // A second save() for the exact same business date collides on
    // fuel_volume_entries' own composite unique index at the SQL level
    // — this deliberately bypasses StoreFuelVolumeEntryRequest's own
    // earlier validation check entirely, to prove the service's own
    // transaction is atomic on its own (a defense-in-depth guarantee
    // independent of the form-request layer), the same reasoning
    // DailyEntryTest's own equivalent test documents. A genuine mid-
    // child-row SQL failure (e.g. a grade-row collision) isn't
    // reachable through the service's own public API — every grade is
    // written exactly once per FuelGrade::cases() — so this is the
    // real failure surface worth proving atomic.
    expect(fn () => $this->service->save(null, ['business_date' => '2026-01-05', 'status' => 'complete', 'notes' => null], sampleGrades(), []))
        ->toThrow(QueryException::class);

    // Same SQLite-only nested-transaction-depth workaround
    // DailyEntryTest's own rollback test documents — stops at level 1
    // (RefreshDatabase's own outer per-test transaction), not 0.
    while (DB::transactionLevel() > 1) {
        DB::rollBack();
    }

    expect(FuelVolumeEntry::query()->count())->toBe(1)
        ->and(FuelVolumeEntryGrade::query()->count())->toBe(3);
});

test('all three grade rows exist after create even when every value is zero', function (): void {
    $entry = $this->service->save(null, ['business_date' => '2026-01-06', 'status' => 'draft', 'notes' => null], [], []);

    expect(FuelVolumeEntryGrade::query()->where('fuel_volume_entry_id', $entry->id)->count())->toBe(3);

    foreach (FuelGrade::cases() as $grade) {
        $row = $entry->gradeRow($grade);

        expect($row)->not->toBeNull()
            ->and($row->tc_volume_ml->isZero())->toBeTrue()
            ->and($row->added_volume_ml->isZero())->toBeTrue();
    }
});

test('two entries for the same store and business date are rejected; a soft-deleted one does not block a new one', function (): void {
    $first = $this->service->save(null, ['business_date' => '2026-01-07', 'status' => 'complete', 'notes' => null], sampleGrades(), []);

    $this->post(route('fuel-volume.entries.store'), fuelVolumePayload(['business_date' => '2026-01-07']))
        ->assertSessionHasErrors('business_date');
    expect(FuelVolumeEntry::query()->where('business_date', '2026-01-07')->count())->toBe(1);

    $first->deleteWithReason('Testing dedup');

    $this->post(route('fuel-volume.entries.store'), fuelVolumePayload(['business_date' => '2026-01-07']))
        ->assertSessionDoesntHaveErrors();
    expect(FuelVolumeEntry::query()->withTrashed()->where('business_date', '2026-01-07')->count())->toBe(2);
});

test('the form request rejects negative volumes and negative prices', function (): void {
    $response = $this->post(route('fuel-volume.entries.store'), fuelVolumePayload([
        'business_date' => '2026-01-08',
        'grades' => sampleGrades(['regular' => ['tc_volume_ml' => '-1.000', 'price_per_litre_mills' => '-1.459']]),
    ]));

    $response->assertSessionHasErrors(['grades.regular.tc_volume_ml', 'grades.regular.price_per_litre_mills']);
    expect(FuelVolumeEntry::query()->count())->toBe(0);
});

test('saving as draft skips completeness but still validates types and uniqueness', function (): void {
    $response = $this->post(route('fuel-volume.entries.store'), fuelVolumePayload([
        'business_date' => '2026-01-09',
        'status' => 'draft',
        'grades' => [],
    ]));

    $response->assertSessionDoesntHaveErrors();
    expect(FuelVolumeEntry::query()->where('business_date', '2026-01-09')->count())->toBe(1);
});

test('soft-deleting and restoring an entry restores its grade rows and delivery tickets', function (): void {
    $entry = $this->service->save(null, ['business_date' => '2026-01-10', 'status' => 'complete', 'notes' => null], sampleGrades(), [
        'regular' => [['id' => '', 'ticket_number' => 'BOL-1', 'volume_ml' => '5000.000']],
    ]);

    $entry->deleteWithReason('Testing cascade');

    expect(FuelVolumeEntry::query()->find($entry->id))->toBeNull()
        ->and(FuelVolumeEntryGrade::query()->where('fuel_volume_entry_id', $entry->id)->count())->toBe(0)
        ->and(FuelVolumeEntryGrade::query()->withTrashed()->where('fuel_volume_entry_id', $entry->id)->count())->toBe(3)
        ->and(FuelVolumeEntryDelivery::query()->withTrashed()->where('fuel_volume_entry_id', $entry->id)->count())->toBe(1);

    FuelVolumeEntry::query()->withTrashed()->findOrFail($entry->id)->restore();

    $restored = FuelVolumeEntry::query()->findOrFail($entry->id);

    expect($restored->trashed())->toBeFalse()
        ->and($restored->grades()->count())->toBe(3)
        ->and($restored->deliveries()->count())->toBe(1);
});

// --- FuelVolumeCalculator ---

test('dispensed is calculated correctly against the previous complete entry and skips draft entries in between', function (): void {
    $this->service->save(null, ['business_date' => '2026-02-01', 'status' => 'complete', 'notes' => null], sampleGrades(['regular' => ['tc_volume_ml' => '20000.000']]), []);
    // A draft in between must be skipped as a baseline, however far its
    // own TC volume is from a plausible reading.
    $this->service->save(null, ['business_date' => '2026-02-02', 'status' => 'draft', 'notes' => null], sampleGrades(['regular' => ['tc_volume_ml' => '99999.000']]), []);
    $day3 = $this->service->save(null, ['business_date' => '2026-02-03', 'status' => 'complete', 'notes' => null], sampleGrades(['regular' => ['tc_volume_ml' => '19500.000']]), []);

    $result = $this->calculator->forGrade($day3, FuelGrade::Regular);

    expect($result->hasPrevious())->toBeTrue()
        ->and($result->previousVolume->toLitres())->toBe('20000.000') // Feb 1's Complete entry, not the Feb 2 draft
        ->and($result->dispensed->toLitres())->toBe('500.000') // 20000 + 0 added - 19500
        ->and($result->gapDays)->toBe(2) // Feb 1 -> Feb 3, a real 2-day gap even though a draft exists on the day between
        ->and($result->warning)->not->toBeNull();
});

test('the first-ever entry for a store produces no dispensed figure and no error', function (): void {
    $entry = $this->service->save(null, ['business_date' => '2026-03-01', 'status' => 'complete', 'notes' => null], sampleGrades(), []);

    $result = $this->calculator->forGrade($entry, FuelGrade::Regular);

    expect($result->hasPrevious())->toBeFalse()
        ->and($result->dispensed)->toBeNull()
        ->and($result->previousVolume)->toBeNull()
        ->and($result->warning)->toBeNull();
});

test('a TC volume higher than the previous reading with no added fuel produces a warning and still saves', function (): void {
    $this->service->save(null, ['business_date' => '2026-04-01', 'status' => 'complete', 'notes' => null], sampleGrades(['regular' => ['tc_volume_ml' => '10000.000']]), []);
    $entry2 = $this->service->save(null, ['business_date' => '2026-04-02', 'status' => 'complete', 'notes' => null], sampleGrades(['regular' => ['tc_volume_ml' => '10500.000']]), []);

    expect($entry2->exists)->toBeTrue();

    $result = $this->calculator->forGrade($entry2, FuelGrade::Regular);

    expect($result->dispensed->thousandths())->toBeLessThan(0)
        ->and($result->warning)->not->toBeNull();
});

test('the FuelVolumeReader contract returns the right entry by store and business date', function (): void {
    $entry = $this->service->save(null, ['business_date' => '2026-07-01', 'status' => 'complete', 'notes' => null], sampleGrades(), []);

    $reader = app(FuelVolumeReader::class);

    expect($reader->forStoreAndDate($this->store->id, '2026-07-01')?->id)->toBe($entry->id)
        ->and($reader->forStoreAndDate($this->store->id, '2099-01-01'))->toBeNull();
});

test('this module has no `use Modules\Entry` import anywhere in its own source', function (): void {
    $root = base_path('modules/FuelVolume');

    $offenders = collect(File::allFiles($root))
        ->reject(fn ($file) => str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'tests'.DIRECTORY_SEPARATOR))
        ->filter(fn ($file) => str_contains(File::get($file->getPathname()), 'use Modules\Entry'))
        ->map(fn ($file) => $file->getRelativePathname());

    expect($offenders->all())->toBe([]);
});

// --- Authorization / FuelVolumeEntryPolicy ---

test('staff can create and edit; staff gets 403 on delete and sees no delete action', function (): void {
    $this->actingAs($this->staff);

    // Today's business date, not an arbitrary hardcoded one — staff is
    // locked out of anything older than lock_after_days, so this test
    // (about the ordinary, common case: a staff member entering
    // *today's* reading) needs a date within that window. Draft, not
    // the payload's own Complete default — a staff member can freely
    // edit their own still-Draft entry, but reopening/editing a
    // Complete one needs manager+ (see the reopen-rule test below),
    // which would otherwise make this specific PUT a 403 rather than
    // the successful edit this test means to prove.
    $today = app(BusinessDayResolver::class)->today()->date->toDateString();

    $this->post(route('fuel-volume.entries.store'), fuelVolumePayload(['business_date' => $today, 'status' => 'draft']))
        ->assertSessionDoesntHaveErrors();
    $entry = FuelVolumeEntry::query()->where('business_date', $today)->firstOrFail();

    $this->put(route('fuel-volume.entries.update', $entry), fuelVolumePayload(['business_date' => $today, 'status' => 'draft', 'notes' => 'Edited by staff']))
        ->assertSessionDoesntHaveErrors();
    expect($entry->fresh()->notes)->toBe('Edited by staff');

    expect($this->staff->cannot('delete', $entry))->toBeTrue();
    $this->delete(route('fuel-volume.entries.destroy', $entry), ['reason' => 'nope'])->assertForbidden();

    $this->get(route('fuel-volume.entries.index'))->assertOk()->assertDontSee('Delete');
});

test('an entry older than the lock window is read-only for staff and editable by an admin', function (): void {
    $oldDate = app(BusinessDayResolver::class)->today()->date->subDays(10)->toDateString();
    $entry = $this->service->save(null, ['business_date' => $oldDate, 'status' => 'draft', 'notes' => null], sampleGrades(), []);

    expect($this->staff->cannot('update', $entry))->toBeTrue()
        ->and($this->admin->can('update', $entry))->toBeTrue();

    $this->actingAs($this->staff)
        ->put(route('fuel-volume.entries.update', $entry), fuelVolumePayload(['business_date' => $oldDate]))
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->put(route('fuel-volume.entries.update', $entry), fuelVolumePayload(['business_date' => $oldDate, 'notes' => 'Edited by admin']))
        ->assertSessionDoesntHaveErrors();

    expect($entry->fresh()->notes)->toBe('Edited by admin');
});

test('a staff member cannot reopen a complete entry; a manager can', function (): void {
    $today = app(BusinessDayResolver::class)->today()->date->toDateString();
    $entry = $this->service->save(null, ['business_date' => $today, 'status' => 'complete', 'notes' => null], sampleGrades(), []);

    expect($this->staff->cannot('update', $entry))->toBeTrue()
        ->and($this->manager->can('update', $entry))->toBeTrue();

    $this->actingAs($this->staff)
        ->put(route('fuel-volume.entries.update', $entry), fuelVolumePayload(['business_date' => $today, 'status' => 'draft']))
        ->assertForbidden();

    $this->actingAs($this->manager)
        ->put(route('fuel-volume.entries.update', $entry), fuelVolumePayload(['business_date' => $today, 'status' => 'draft']))
        ->assertSessionDoesntHaveErrors();

    expect($entry->fresh()->status)->toBe(FuelVolumeEntryStatus::Draft);
});

// "The forms guard script passes across every new Blade file" isn't a
// Pest test here — scripts/check-conventions.sh is a composer-check
// step (git-grep-based, only sees tracked files), the same architecture
// check-dates.sh/pint/phpstan already use; no guard script in this repo
// has a Pest-test wrapper. Run manually (`bash scripts/check-conventions.sh`)
// after every session touching Blade files — DailyEntryTest's own
// equivalent comment documents the same resolution.

// "Adding a fourth case to FuelGrade surfaces it in the form, the index,
// and the calculator with no other code change" was verified by hand
// during this module's build: a temporary fourth case was added to
// Modules\FuelVolume\Enums\FuelGrade, confirmed to appear automatically
// in the create/edit form (one @foreach over FuelGrade::cases()), the
// index table/month-totals strip (same), and FuelVolumeCalculator (grade-
// agnostic, takes a FuelGrade argument) with zero other code touched, then
// reverted — not left as a permanent Pest test, since a test that mutates
// and reverts the real enum source file mid-suite is exactly the kind of
// fragile, non-repeatable check a CI run shouldn't depend on.
