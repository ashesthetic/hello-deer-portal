<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Modules\Core\Enums\Role;
use Modules\Core\Exceptions\RoleAssignmentException;
use Modules\Core\Http\Requests\ChangeUserRoleRequest;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;
use Modules\Core\Services\UserRoleService;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
});

test('an actor cannot change their own role', function (): void {
    $actor = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);

    app(UserRoleService::class)->changeRole($actor, $actor, Role::Manager);
})->throws(RoleAssignmentException::class);

test('an actor cannot grant a role above their own level', function (): void {
    $actor = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $target = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    app(UserRoleService::class)->changeRole($actor, $target, Role::Admin);
})->throws(RoleAssignmentException::class);

test('a super admin can be demoted while another super admin remains', function (): void {
    $superAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);
    $otherSuperAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);

    app(UserRoleService::class)->changeRole($otherSuperAdmin, $superAdmin, Role::Admin);

    expect($superAdmin->fresh()->role)->toBe(Role::Admin);
});

test('the sole remaining super admin cannot be demoted by anyone', function (): void {
    $superAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);
    $admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);

    app(UserRoleService::class)->changeRole($admin, $superAdmin, Role::Manager);
})->throws(RoleAssignmentException::class);

test('deleting the sole remaining super admin is blocked', function (): void {
    $superAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);

    $superAdmin->delete();
})->throws(RoleAssignmentException::class);

test('a super admin can be deleted while another remains', function (): void {
    $superAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);
    User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);

    $superAdmin->delete();

    expect(User::query()->find($superAdmin->id))->toBeNull();
});

test('a successful role change writes an audit record with the role diff', function (): void {
    // No manual Audit::record() call in UserRoleService any more — User
    // carries #[Audited(AuditTier::Operational)], so the global
    // eloquent.* listener captures $target->save()'s role change as an
    // ordinary `updated` event. See Modules\Core\Listeners\AuditEloquentEvents.
    $actor = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);
    $target = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    $this->actingAs($actor);

    app(UserRoleService::class)->changeRole($actor, $target, Role::Manager);

    $audit = Audit::query()
        ->where('subject_type', User::class)
        ->where('subject_id', $target->id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->changes)->toHaveKey('role')
        ->and($audit->changes['role']['old'])->toBe(Role::Staff->value)
        ->and($audit->changes['role']['new'])->toBe(Role::Manager->value)
        ->and($audit->user_id)->toBe($actor->id)
        ->and($audit->user_role)->toBe(Role::Admin->value);
});

test('a role-change audit row keeps its actor role snapshot after that actor is later promoted', function (): void {
    // user_name/user_role are written as snapshots at the time of the
    // change — never a live join back to users — so "the manager
    // approved this" stays true in history even after a promotion.
    $manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $target = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    $this->actingAs($manager);
    app(UserRoleService::class)->changeRole($manager, $target, Role::Manager);

    $audit = Audit::query()
        ->where('subject_type', User::class)
        ->where('subject_id', $target->id)
        ->where('event', 'updated')
        ->latest('id')
        ->firstOrFail();

    $admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);
    $this->actingAs($admin);
    app(UserRoleService::class)->changeRole($admin, $manager, Role::Admin);

    expect($audit->fresh()->user_role)->toBe(Role::Manager->value);
});

test('a crafted role field beyond what the actor may grant is rejected', function (): void {
    Route::middleware(['web', 'auth'])->post('/__test/change-role/{target}', function (ChangeUserRoleRequest $request, User $target) {
        $target->update(['role' => $request->validated('role')]);

        return response()->noContent();
    });

    $manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $target = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    $this->actingAs($manager)
        ->post("/__test/change-role/{$target->id}", ['role' => Role::SuperAdmin->value])
        ->assertSessionHasErrors('role');

    expect($target->fresh()->role)->toBe(Role::Staff);
});
