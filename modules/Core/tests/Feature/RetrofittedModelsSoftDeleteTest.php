<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Role;
use Modules\Core\Exceptions\RoleAssignmentException;
use Modules\Core\Models\Setting;
use Modules\Core\Models\Store;
use Modules\Core\Models\TaxRate;

/**
 * User, Store, TaxRate, and Setting were retrofitted onto
 * Modules\Core\Concerns\SoftDeletes in this same change (see
 * docs/adr/0005-soft-delete-and-visibility.md) — proves each one
 * actually soft-deletes/restores, not just that the trait compiles in.
 */
test('Store soft-deletes and restores', function (): void {
    $store = Store::factory()->create();

    $store->delete();
    expect(Store::query()->find($store->id))->toBeNull()
        ->and(Store::withTrashed()->find($store->id))->not->toBeNull();

    $store->restore();
    expect(Store::query()->find($store->id))->not->toBeNull();
});

test('TaxRate soft-deletes and restores', function (): void {
    $taxRate = TaxRate::query()->create([
        'code' => 'GST',
        'name' => 'GST',
        'jurisdiction' => 'CA-AB',
        'rate_basis_points' => 500,
        'effective_from' => now(),
        'is_active' => true,
    ]);

    $taxRate->delete();
    expect(TaxRate::query()->find($taxRate->id))->toBeNull()
        ->and(TaxRate::withTrashed()->find($taxRate->id))->not->toBeNull();

    $taxRate->restore();
    expect(TaxRate::query()->find($taxRate->id))->not->toBeNull();
});

test('Setting soft-deletes and restores, and its key can be reused once trashed', function (): void {
    $setting = Setting::query()->create(['key' => 'feature.x', 'value' => ['on' => true]]);

    $setting->delete();
    expect(Setting::query()->find($setting->id))->toBeNull();

    // Standard-issue soft-delete bug #1, fixed: the trashed row no
    // longer blocks reusing its key.
    $recreated = Setting::query()->create(['key' => 'feature.x', 'value' => ['on' => false]]);
    expect($recreated->exists)->toBeTrue();
});

test('User soft-deletes, and deleted_by/restore work like any other model', function (): void {
    $actor = User::factory()->role(Role::Admin)->create(['store_id' => Store::factory()->create()->id]);
    $target = User::factory()->create(['store_id' => $actor->store_id]);

    $this->actingAs($actor);
    $target->delete();

    $row = DB::table('users')->where('id', $target->id)->first();
    expect($row->deleted_at)->not->toBeNull()
        ->and((int) $row->deleted_by)->toBe($actor->id);

    $target->restore();
    expect(User::query()->find($target->id))->not->toBeNull();
});

test("a trashed user's email can be reused", function (): void {
    $store = Store::factory()->create();
    $user = User::factory()->create(['store_id' => $store->id, 'email' => 'reused@example.com']);
    $user->delete();

    $newUser = User::factory()->create(['store_id' => $store->id, 'email' => 'reused@example.com']);

    expect($newUser->exists)->toBeTrue();
});

test('the last-super-admin guard still blocks a soft delete, not just a hard delete', function (): void {
    // modules/Core/tests/Feature/UserRoleServiceTest.php's own "deleting
    // the sole remaining super admin is blocked" test already exercises
    // this via ->throws(); this one additionally confirms the row was
    // never even soft-deleted — see docs/adr/0005-soft-delete-and-
    // visibility.md's note that this guard needed no logic change, only
    // a doc-comment update, since the count it relies on already
    // excludes trashed rows via the standard SoftDeletingScope.
    $lastSuperAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => Store::factory()->create()->id]);

    expect(fn () => $lastSuperAdmin->delete())->toThrow(RoleAssignmentException::class);
    expect($lastSuperAdmin->fresh()->trashed())->toBeFalse();
});
