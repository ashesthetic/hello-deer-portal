<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\Support\MenuRegistry;
use Modules\Entry\Models\Section;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
});

test('manager gets 403 on every Sections route', function (): void {
    $section = Section::factory()->for($this->store)->create();

    $this->actingAs($this->manager)->get(route('entry.sections.index'))->assertForbidden();
    $this->actingAs($this->manager)->get(route('entry.sections.create'))->assertForbidden();
    $this->actingAs($this->manager)->post(route('entry.sections.store'), ['name' => 'x', 'profit_percentage' => '0'])->assertForbidden();
    $this->actingAs($this->manager)->get(route('entry.sections.edit', $section))->assertForbidden();
    $this->actingAs($this->manager)->put(route('entry.sections.update', $section), ['name' => 'x', 'profit_percentage' => '0'])->assertForbidden();
    $this->actingAs($this->manager)->delete(route('entry.sections.destroy', $section), ['reason' => 'x'])->assertForbidden();
    $this->actingAs($this->manager)->post(route('entry.sections.restore', $section))->assertForbidden();
});

test('admin is not forbidden from the Sections index', function (): void {
    $admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);

    $this->actingAs($admin)->get(route('entry.sections.index'))->assertOk();
});

test('manager sees no Sections menu item, admin does', function (): void {
    $admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);

    $managerKeys = collect(MenuRegistry::forUser($this->manager))->pluck('children')->flatten(1)->pluck('key');
    $adminKeys = collect(MenuRegistry::forUser($admin))->pluck('children')->flatten(1)->pluck('key');

    expect($managerKeys)->not->toContain('entry.sections')
        ->and($adminKeys)->toContain('entry.sections');
});
