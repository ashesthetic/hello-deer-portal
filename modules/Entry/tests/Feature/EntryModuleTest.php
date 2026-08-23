<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\ModuleManager;

test('entry module is enabled and discovered', function (): void {
    $names = collect(app(ModuleManager::class)->all())->pluck('name');

    expect($names)->toContain('Entry');
});

test('daily data placeholder page renders for staff', function (): void {
    $staff = User::factory()->role(Role::Staff)->create();

    $this->actingAs($staff)
        ->get(route('entry.daily-data'))
        ->assertOk()
        ->assertSee('Daily Data')
        ->assertSee('Nothing here yet');
});
