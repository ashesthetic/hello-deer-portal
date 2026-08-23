<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\ModuleManager;

test('entry module is enabled and discovered', function (): void {
    $names = collect(app(ModuleManager::class)->all())->pluck('name');

    expect($names)->toContain('Entry');
});

test('daily data placeholder page renders for admin', function (): void {
    $admin = User::factory()->role(Role::Admin)->create();

    $this->actingAs($admin)
        ->get(route('entry.daily-data'))
        ->assertOk()
        ->assertSee('Daily Data')
        ->assertSee('Nothing here yet');
});

test('daily data placeholder page is forbidden below admin', function (): void {
    $manager = User::factory()->role(Role::Manager)->create();

    $this->actingAs($manager)
        ->get(route('entry.daily-data'))
        ->assertForbidden();
});
