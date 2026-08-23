<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;
use Modules\Core\Support\CorrelationId;

/**
 * Throwaway fixtures — Core's own tests can't depend on Demo. Proves
 * $cascadeDeletes (Modules\Core\Support\SoftDeleteCascade), hooked from
 * Modules\Core\Concerns\SoftDeletes::bootSoftDeletes().
 */
final class SoftDeleteCascadeTestParent extends EloquentModel implements SoftDeletable
{
    use SoftDeletes;

    protected $table = 'soft_delete_cascade_test_parents';

    protected $fillable = ['name'];

    /** @var array<int, string> */
    protected array $cascadeDeletes = ['children'];

    public function children(): HasMany
    {
        return $this->hasMany(SoftDeleteCascadeTestChild::class, 'parent_id');
    }
}

final class SoftDeleteCascadeTestChild extends EloquentModel implements SoftDeletable
{
    use SoftDeletes;

    protected $table = 'soft_delete_cascade_test_children';

    protected $fillable = ['parent_id', 'name'];

    /**
     * Lets one test simulate a mid-cascade failure by naming a child
     * 'boom'.
     */
    protected static function booted(): void
    {
        self::deleting(function (self $child): void {
            if ($child->name === 'boom') {
                throw new RuntimeException('simulated cascade failure');
            }
        });
    }
}

beforeEach(function (): void {
    Schema::create('soft_delete_cascade_test_parents', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
        $table->softDeletes();
        $table->unsignedBigInteger('deleted_by')->nullable();
    });

    Schema::create('soft_delete_cascade_test_children', function ($table): void {
        $table->id();
        $table->foreignId('parent_id');
        $table->string('name');
        $table->timestamps();
        $table->softDeletes();
        $table->unsignedBigInteger('deleted_by')->nullable();
    });

    $this->actingAs(User::factory()->create(['store_id' => Store::factory()->create()->id]));
});

afterEach(function (): void {
    Schema::dropIfExists('soft_delete_cascade_test_children');
    Schema::dropIfExists('soft_delete_cascade_test_parents');
});

test('deleting a parent cascades to its children, all sharing one correlation_id', function (): void {
    $parent = SoftDeleteCascadeTestParent::query()->create(['name' => 'Parent']);
    $childA = $parent->children()->create(['name' => 'A']);
    $childB = $parent->children()->create(['name' => 'B']);

    app(CorrelationId::class)->set('corr-cascade-1');
    $parent->delete();

    expect($childA->fresh()->trashed())->toBeTrue()
        ->and($childB->fresh()->trashed())->toBeTrue();

    $parentAudit = Audit::query()->where('subject_type', SoftDeleteCascadeTestParent::class)->where('subject_id', $parent->id)->where('event', 'deleted')->latest('id')->first();
    $childAAudit = Audit::query()->where('subject_type', SoftDeleteCascadeTestChild::class)->where('subject_id', $childA->id)->where('event', 'deleted')->latest('id')->first();
    $childBAudit = Audit::query()->where('subject_type', SoftDeleteCascadeTestChild::class)->where('subject_id', $childB->id)->where('event', 'deleted')->latest('id')->first();

    expect($childAAudit->correlation_id)->toBe($parentAudit->correlation_id)
        ->and($childBAudit->correlation_id)->toBe($parentAudit->correlation_id);
});

test('a mid-cascade failure rolls back the whole cascade and leaves the parent untouched', function (): void {
    $parent = SoftDeleteCascadeTestParent::query()->create(['name' => 'Parent']);
    $okChild = $parent->children()->create(['name' => 'ok']);
    $boomChild = $parent->children()->create(['name' => 'boom']);

    app(CorrelationId::class)->set('corr-cascade-2');

    expect(fn () => $parent->delete())->toThrow(RuntimeException::class);

    expect($parent->fresh()->trashed())->toBeFalse()
        ->and($okChild->fresh()->trashed())->toBeFalse()
        ->and($boomChild->fresh()->trashed())->toBeFalse();
});

test('restoring a parent restores only children deleted in that same operation', function (): void {
    $parent = SoftDeleteCascadeTestParent::query()->create(['name' => 'Parent']);
    $childA = $parent->children()->create(['name' => 'A']);
    $childB = $parent->children()->create(['name' => 'B']);

    app(CorrelationId::class)->set('corr-1');
    $parent->delete();

    app(CorrelationId::class)->set('corr-2');
    $parent->restore();

    expect($childA->fresh()->trashed())->toBeFalse()
        ->and($childB->fresh()->trashed())->toBeFalse();

    // B is deleted on its own, independently of the parent — a
    // different operation, a different correlation_id.
    app(CorrelationId::class)->set('corr-3');
    $childB->fresh()->delete();

    // The parent is deleted again — cascade only touches A (B is
    // already trashed, so the default-scoped relation query never
    // includes it).
    app(CorrelationId::class)->set('corr-4');
    $parent->delete();

    app(CorrelationId::class)->set('corr-5');
    $parent->restore();

    expect($childA->fresh()->trashed())->toBeFalse() // restored — deleted under corr-4, same as the parent's last delete
        ->and($childB->fresh()->trashed())->toBeTrue(); // stays trashed — deleted under corr-3, a different operation
});
