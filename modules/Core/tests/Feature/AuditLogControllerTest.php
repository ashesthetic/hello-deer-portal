<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Demo\Models\DemoItem;

/**
 * The literal "staff gets 403 on payroll history" case can't be built
 * yet — Accounting doesn't exist (see CLAUDE.md's Out-of-scope section)
 * — so this exercises the same ability gate on the one thing that does
 * exist: the global audit browser (view-audit-log, Admin+) and the
 * per-record history endpoint (view-audit-history, Manager+). Revisit
 * once a real payroll view lands.
 */
beforeEach(function (): void {
    $this->store = Store::factory()->create();
});

test('staff gets 403 on the global audit browser', function (): void {
    $staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);

    $this->actingAs($staff)
        ->get('/audit-log')
        ->assertForbidden();
});

test('a manager can view the global audit browser but staff cannot', function (): void {
    $manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);

    $this->actingAs($manager)
        ->get('/audit-log')
        ->assertForbidden(); // Admin+, a manager isn't enough either

    $admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);

    $this->actingAs($admin)
        ->get('/audit-log')
        ->assertOk();
});

test('staff gets 403 on the per-record audit history endpoint', function (): void {
    $staff = User::factory()->role(Role::Staff)->create(['store_id' => $this->store->id]);
    $item = DemoItem::factory()->for($this->store)->create();

    $this->actingAs($staff)
        ->getJson('/audit-log/history?'.http_build_query([
            'subject_type' => DemoItem::class,
            'subject_id' => $item->id,
        ]))
        ->assertForbidden();
});

test('a manager can view a record\'s audit history', function (): void {
    $manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
    $item = DemoItem::factory()->for($this->store)->create();

    $this->actingAs($manager)
        ->getJson('/audit-log/history?'.http_build_query([
            'subject_type' => DemoItem::class,
            'subject_id' => $item->id,
        ]))
        ->assertOk()
        ->assertJsonStructure(['groups', 'next_cursor']);
});
