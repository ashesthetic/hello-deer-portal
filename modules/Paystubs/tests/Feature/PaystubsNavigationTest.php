<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\Support\MenuRegistry;

/**
 * "Employee -> Paystubs -> {All Paystubs, Generate Paystubs}" registers
 * as two sibling children of Employee's own root item, not a
 * third-level node — .claude/rules/navigation.md caps depth at two
 * levels. See PaystubsServiceProvider's own $navItems docblock.
 */
test('All Paystubs and Generate Paystubs both appear under Employee for an admin', function (): void {
    $store = Store::factory()->create();
    $admin = User::factory()->role(Role::Admin)->create(['store_id' => $store->id]);

    $employeeChildren = collect(MenuRegistry::forUser($admin))
        ->firstWhere('key', 'employee')['children'] ?? collect();

    $childKeys = collect($employeeChildren)->pluck('key');

    expect($childKeys)->toContain('employee.all-paystubs')
        ->and($childKeys)->toContain('employee.generate-paystubs');
});

test('neither Paystubs item appears for a manager or staff member', function (): void {
    $store = Store::factory()->create();
    $manager = User::factory()->role(Role::Manager)->create(['store_id' => $store->id]);
    $staff = User::factory()->role(Role::Staff)->create(['store_id' => $store->id]);

    foreach ([$manager, $staff] as $user) {
        $employeeChildren = collect(MenuRegistry::forUser($user))
            ->firstWhere('key', 'employee')['children'] ?? collect();

        $childKeys = collect($employeeChildren)->pluck('key');

        expect($childKeys)->not->toContain('employee.all-paystubs')
            ->and($childKeys)->not->toContain('employee.generate-paystubs');
    }
});
