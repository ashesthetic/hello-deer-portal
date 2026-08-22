<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Models\Store;

/**
 * A throwaway fixture model, not a real business model — Core's own
 * tests can't depend on Demo (or any other module) to prove BelongsToStore
 * works, since Demo is meant to be deleted once its job (showing the
 * pattern) is done.
 */
final class BelongsToStoreScopeTestWidget extends EloquentModel
{
    use BelongsToStore;

    protected $table = 'belongs_to_store_scope_test_widgets';

    protected $fillable = ['store_id', 'name'];
}

beforeEach(function (): void {
    Schema::create('belongs_to_store_scope_test_widgets', function ($table): void {
        $table->id();
        $table->foreignId('store_id');
        $table->string('name');
        $table->timestamps();
    });
});

afterEach(function (): void {
    Schema::dropIfExists('belongs_to_store_scope_test_widgets');
});

test('a new record is auto-assigned the current store', function (): void {
    $store = Store::factory()->create();
    $this->actingAs(User::factory()->create(['store_id' => $store->id]));

    $widget = BelongsToStoreScopeTestWidget::query()->create(['name' => 'Test']);

    expect($widget->store_id)->toBe($store->id);
});

test('queries are scoped to the current store only', function (): void {
    $storeA = Store::factory()->create();
    $storeB = Store::factory()->create();

    BelongsToStoreScopeTestWidget::query()->create(['store_id' => $storeA->id, 'name' => 'In A']);
    BelongsToStoreScopeTestWidget::query()->create(['store_id' => $storeB->id, 'name' => 'In B']);

    $this->actingAs(User::factory()->create(['store_id' => $storeA->id]));

    $visible = BelongsToStoreScopeTestWidget::query()->pluck('name');

    expect($visible)->toContain('In A')->not->toContain('In B');
});

test('falls back to the configured default store when there is no authenticated user', function (): void {
    Auth::logout();
    config(['core.default_store_id' => Store::factory()->create()->id]);

    $widget = BelongsToStoreScopeTestWidget::query()->create(['name' => 'Console context']);

    expect($widget->store_id)->toBe(config('core.default_store_id'));
});
