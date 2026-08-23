<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;

beforeEach(function (): void {
    $this->store = Store::factory()->create();

    Route::middleware(['web', 'auth', 'role.min:manager'])->get('/__test/manager-only', fn () => 'ok');
});

test('a role below the minimum is forbidden', function (): void {
    $staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    $this->actingAs($staff)->get('/__test/manager-only')->assertForbidden();
});

test('a role at or above the minimum is allowed', function (): void {
    $manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);

    $this->actingAs($manager)->get('/__test/manager-only')->assertOk();
});

test('an unknown role string in the route definition throws loudly', function (): void {
    Route::middleware(['web', 'auth', 'role.min:not-a-real-role'])->get('/__test/bad-role', fn () => 'ok');

    $manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);

    // Without this, Laravel's exception handler would catch the ValueError
    // and render it as a 500 response instead of letting it propagate —
    // the whole point of this test is that a typo'd role name fails
    // loudly rather than silently, so the raw exception is what matters.
    $this->withoutExceptionHandling();

    $this->actingAs($manager)->get('/__test/bad-role');
})->throws(ValueError::class);

test('the 403 response is JSON when the request expects JSON', function (): void {
    $staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    $this->actingAs($staff)
        ->getJson('/__test/manager-only')
        ->assertStatus(403)
        ->assertJsonStructure(['message']);
});

test('the 403 response renders the error page for a plain web request', function (): void {
    $staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    $this->actingAs($staff)
        ->get('/__test/manager-only')
        ->assertStatus(403)
        ->assertSee('403');
});
