<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Support\Nav;

test('visibleItems() filters out items the user cannot see', function (): void {
    Nav::register('Manager Only', 'dashboard', 'manage-schedules');

    $staff = User::factory()->role(Role::Staff)->make();
    $manager = User::factory()->role(Role::Manager)->make();

    expect(array_column(Nav::visibleItems($staff), 'label'))->not->toContain('Manager Only')
        ->and(array_column(Nav::visibleItems($manager), 'label'))->toContain('Manager Only');
});
