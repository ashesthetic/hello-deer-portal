<?php

declare(strict_types=1);

use Modules\Core\Enums\Role;

test('levels are strictly ordered per the role hierarchy', function (): void {
    expect(Role::Staff->level())->toBeLessThan(Role::Manager->level())
        ->and(Role::Manager->level())->toBeLessThan(Role::Admin->level())
        ->and(Role::Admin->level())->toBeLessThan(Role::SuperAdmin->level());
});

test('atLeast() compares by level', function (): void {
    expect(Role::Admin->atLeast(Role::Manager))->toBeTrue()
        ->and(Role::Staff->atLeast(Role::Manager))->toBeFalse()
        ->and(Role::Manager->atLeast(Role::Manager))->toBeTrue();
});

test('assignableBy() returns every role at or below the actor level', function (): void {
    expect(Role::assignableBy(Role::Manager))->toBe([Role::Staff, Role::Manager])
        ->and(Role::assignableBy(Role::SuperAdmin))->toBe(Role::cases())
        ->and(Role::assignableBy(Role::Staff))->toBe([Role::Staff]);
});

test('every role has a label and a badge', function (Role $role): void {
    expect($role->label())->not->toBeEmpty()
        ->and($role->badge())->toContain('ring-');
})->with(Role::cases());
