<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Models\Store;

/**
 * A throwaway fixture — Core's own tests can't depend on Demo. Proves
 * Modules\Core\Concerns\SoftDeletes actually persists deleted_by (the
 * exact bug the trait exists to prevent: Illuminate's own
 * runSoftDelete() only ever flushes deleted_at/updated_at, so a plain
 * `deleting` listener setting $model->deleted_by would silently never
 * reach the database).
 */
final class SoftDeletesTraitTestWidget extends EloquentModel
{
    use SoftDeletes;

    protected $table = 'soft_deletes_trait_test_widgets';

    protected $fillable = ['name'];
}

beforeEach(function (): void {
    Schema::create('soft_deletes_trait_test_widgets', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
        $table->softDeletes();
        $table->foreignId('deleted_by')->nullable();
    });
});

afterEach(function (): void {
    Schema::dropIfExists('soft_deletes_trait_test_widgets');
});

test('delete() persists both deleted_at and deleted_by to the database, not just in memory', function (): void {
    $actor = User::factory()->create(['store_id' => Store::factory()->create()->id]);
    $this->actingAs($actor);

    $widget = SoftDeletesTraitTestWidget::query()->create(['name' => 'Widget']);
    $widget->delete();

    // Read straight from the DB — a query builder select, bypassing the
    // Eloquent model's own (possibly stale in-memory) attribute cache —
    // to prove the write really happened, not merely that $widget's own
    // in-memory state looks right.
    $row = DB::table('soft_deletes_trait_test_widgets')->where('id', $widget->id)->first();

    expect($row->deleted_at)->not->toBeNull()
        ->and((int) $row->deleted_by)->toBe($actor->id);
});

test('restore() nulls both deleted_at and deleted_by', function (): void {
    $actor = User::factory()->create(['store_id' => Store::factory()->create()->id]);
    $this->actingAs($actor);

    $widget = SoftDeletesTraitTestWidget::query()->create(['name' => 'Widget']);
    $widget->delete();
    $widget->restore();

    $row = DB::table('soft_deletes_trait_test_widgets')->where('id', $widget->id)->first();

    expect($row->deleted_at)->toBeNull()
        ->and($row->deleted_by)->toBeNull();
});

test('the default query excludes trashed rows; withTrashed()/onlyTrashed() still find them', function (): void {
    $widget = SoftDeletesTraitTestWidget::query()->create(['name' => 'Widget']);
    $widget->delete();

    expect(SoftDeletesTraitTestWidget::query()->find($widget->id))->toBeNull()
        ->and(SoftDeletesTraitTestWidget::withTrashed()->find($widget->id))->not->toBeNull()
        ->and(SoftDeletesTraitTestWidget::onlyTrashed()->find($widget->id))->not->toBeNull();
});
