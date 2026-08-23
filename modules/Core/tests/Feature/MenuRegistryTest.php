<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Support\MenuRegistry;

test('a registered item appears in the tree with no core file edited', function (): void {
    MenuRegistry::register(key: 'test.standalone', label: 'Standalone', route: 'dashboard');

    $keys = array_column(MenuRegistry::resolveForRole(Role::Staff), 'key');

    expect($keys)->toContain('test.standalone');
});

test('forUser() resolves a real Eloquent user\'s role, not just a role passed directly', function (): void {
    MenuRegistry::register(key: 'test.for-user', label: 'For User', route: 'dashboard');

    $staff = User::factory()->role(Role::Staff)->create();

    $keys = array_column(MenuRegistry::forUser($staff), 'key');

    expect($keys)->toContain('test.for-user');
});

test('an item is hidden for a user lacking its ability', function (): void {
    MenuRegistry::register(key: 'test.manager-only', label: 'Manager Only', route: 'dashboard', ability: 'manage-schedules');

    $staffKeys = array_column(MenuRegistry::resolveForRole(Role::Staff), 'key');
    $managerKeys = array_column(MenuRegistry::resolveForRole(Role::Manager), 'key');

    expect($staffKeys)->not->toContain('test.manager-only')
        ->and($managerKeys)->toContain('test.manager-only');
});

test('a parent with all children hidden is itself hidden', function (): void {
    MenuRegistry::register(key: 'test.parent', label: 'Parent', route: null);
    MenuRegistry::register(key: 'test.parent.child', label: 'Child', route: 'dashboard', parent: 'test.parent', ability: 'manage-schedules');

    $staffKeys = array_column(MenuRegistry::resolveForRole(Role::Staff), 'key');
    $managerKeys = array_column(MenuRegistry::resolveForRole(Role::Manager), 'key');

    expect($staffKeys)->not->toContain('test.parent')
        ->and($managerKeys)->toContain('test.parent');
});

test('active state resolves for a child route', function (): void {
    MenuRegistry::register(key: 'test.section', label: 'Section', route: null);
    MenuRegistry::register(key: 'test.section.page', label: 'Page', route: 'dashboard', parent: 'test.section');

    $staff = User::factory()->role(Role::Staff)->create();

    $this->actingAs($staff)->get('/dashboard');

    $tree = MenuRegistry::resolveForRole(Role::Staff);
    $parent = collect($tree)->firstWhere('key', 'test.section');
    $child = collect($parent['children'])->firstWhere('key', 'test.section.page');

    expect(MenuRegistry::isActive($child))->toBeTrue()
        ->and(MenuRegistry::isAncestorActive($parent))->toBeTrue();
});

test('every real module\'s own nav items survive real app boot together, not just Core\'s', function (): void {
    // Regression guard: Core's own register() discovers and registers
    // every other module (ModuleManager::registerProviders()), which
    // means a module like Demo/Entry actually finishes registering —
    // and later boots — *before* Core's own boot() runs, even though
    // Core is registered first. MenuRegistry::reset() has to run in
    // Core's register(), not boot(), or it wipes out every item a
    // module already registered by the time Core gets to it. This test
    // exercises the real app boot (no manual MenuRegistry::register()
    // calls), unlike every other test in this file.
    $staffKeys = array_column(MenuRegistry::resolveForRole(Role::Staff), 'key');

    expect($staffKeys)->toContain('dashboard') // Core
        ->toContain('demo.items'); // Demo

    // Entry's 'view-daily-entry' ability is Admin-floor — Staff doesn't
    // reach it (and 'entry', its parent, hides with its only child).
    $adminKeys = array_column(MenuRegistry::resolveForRole(Role::Admin), 'key');

    expect($adminKeys)->toContain('entry');
});

test('a third level of nesting throws', function (): void {
    MenuRegistry::register(key: 'test.root', label: 'Root', route: null);
    MenuRegistry::register(key: 'test.root.child', label: 'Child', route: 'dashboard', parent: 'test.root');

    expect(fn () => MenuRegistry::register(key: 'test.root.child.grandchild', label: 'Grandchild', route: 'dashboard', parent: 'test.root.child'))
        ->toThrow(LogicException::class);
});
