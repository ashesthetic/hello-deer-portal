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

test('a successful role change writes an audit record', function (): void {
    $actor = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);
    $target = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    $this->actingAs($actor);

    app(UserRoleService::class)->changeRole($actor, $target, Role::Manager);

    expect(
        Audit::query()->where('auditable_type', User::class)
            ->where('auditable_id', $target->id)
            ->where('action', 'role_changed')
            ->exists()
    )->toBeTrue();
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
