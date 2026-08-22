<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Models\Store;
use Modules\Demo\Models\DemoItem;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->user = User::factory()->create(['store_id' => $this->store->id]);
});

test('index lists only items belonging to the current store', function (): void {
    DemoItem::factory()->for($this->store)->create(['name' => 'Mine']);
    DemoItem::factory()->for(Store::factory())->create(['name' => 'Someone else\'s']);

    $this->actingAs($this->user)
        ->get(route('demo.items.index'))
        ->assertOk()
        ->assertSee('Mine')
        ->assertDontSee('Someone else\'s');
});

test('create form renders', function (): void {
    $this->actingAs($this->user)
        ->get(route('demo.items.create'))
        ->assertOk();
});

test('store creates an item, parsing the dollar amount into exact cents', function (): void {
    $this->actingAs($this->user)
        ->post(route('demo.items.store'), [
            'name' => 'Widget',
            'quantity' => 5,
            'unit_price' => '12.34',
            'notes' => null,
        ])
        ->assertRedirect(route('demo.items.index'));

    $item = DemoItem::query()->where('name', 'Widget')->firstOrFail();

    expect($item->store_id)->toBe($this->store->id)
        ->and($item->unit_price_cents->cents())->toBe(1234);
});

test('store is validated', function (): void {
    $this->actingAs($this->user)
        ->post(route('demo.items.store'), ['name' => ''])
        ->assertSessionHasErrors(['name', 'quantity', 'unit_price']);
});

test('update changes an item', function (): void {
    $item = DemoItem::factory()->for($this->store)->create(['name' => 'Old name']);

    $this->actingAs($this->user)
        ->put(route('demo.items.update', $item), [
            'name' => 'New name',
            'quantity' => $item->quantity,
            'unit_price' => '1.00',
            'notes' => null,
        ])
        ->assertRedirect(route('demo.items.index'));

    expect($item->fresh()->name)->toBe('New name');
});

test('destroy soft-deletes the item, keeping the row and writing an audit trail', function (): void {
    $owner = User::factory()->create(['store_id' => $this->store->id]);
    Role::query()->firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
    $owner->assignRole('owner');

    $item = DemoItem::factory()->for($this->store)->create();

    $this->actingAs($owner)
        ->delete(route('demo.items.destroy', $item))
        ->assertRedirect(route('demo.items.index'));

    $stillThere = DemoItem::withTrashed()->find($item->id);

    expect(DemoItem::query()->find($item->id))->toBeNull() // hidden by the default scope
        ->and($stillThere)->not->toBeNull() // never hard-deleted
        ->and($stillThere->audits()->where('action', 'deleted')->exists())->toBeTrue();
});

test('a cashier cannot delete an item', function (): void {
    Role::query()->firstOrCreate(['name' => 'cashier', 'guard_name' => 'web']);
    $this->user->assignRole('cashier');

    $item = DemoItem::factory()->for($this->store)->create();

    $this->actingAs($this->user)
        ->delete(route('demo.items.destroy', $item))
        ->assertForbidden();

    expect(DemoItem::query()->find($item->id))->not->toBeNull();
});
