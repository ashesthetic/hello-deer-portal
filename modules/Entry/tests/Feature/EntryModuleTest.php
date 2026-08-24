<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\ModuleManager;

test('entry module is enabled and discovered', function (): void {
    $names = collect(app(ModuleManager::class)->all())->pluck('name');

    expect($names)->toContain('Entry');
});

// The placeholder view this used to assert against ("Nothing here yet")
// is gone as of Daily Data's own Phase 1/2 build — a real index view
// lands in Phase 4, so a content assertion belongs there, not here. The
// authorization boundary (Admin and above only, confirmed during Daily
// Data's own Phase 0) is real today regardless of the view, and doesn't
// depend on it existing — authorize() runs before view() ever does.
test('daily data index is forbidden below admin', function (): void {
    $manager = User::factory()->role(Role::Manager)->create();

    $this->actingAs($manager)
        ->get(route('entry.daily-data.index'))
        ->assertForbidden();
});
