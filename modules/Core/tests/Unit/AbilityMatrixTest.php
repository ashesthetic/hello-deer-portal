<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Modules\Core\Enums\Role;

test('every Role-valued ability allows exactly the roles at or above its minimum', function (): void {
    $abilities = array_filter(config('abilities'), static fn ($value): bool => $value instanceof Role);

    expect($abilities)->not->toBeEmpty();

    foreach ($abilities as $ability => $minimum) {
        foreach (Role::cases() as $role) {
            $user = User::factory()->role($role)->make();

            expect(Gate::forUser($user)->allows($ability))
                ->toBe($role->atLeast($minimum), "ability [{$ability}] / role [{$role->value}]");
        }
    }
});
