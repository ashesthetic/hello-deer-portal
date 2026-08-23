<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Attributes\Audited;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Exceptions\MissingDeletionReasonException;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;

/**
 * Throwaway fixtures — Core's own tests can't depend on Demo.
 */
#[Audited(AuditTier::Financial)]
final class DeletionReasonTestFinancialWidget extends EloquentModel
{
    use SoftDeletes;

    protected $table = 'deletion_reason_test_financial_widgets';

    protected $fillable = ['name'];
}

#[Audited(AuditTier::Operational)]
final class DeletionReasonTestOperationalWidget extends EloquentModel
{
    use SoftDeletes;

    protected $table = 'deletion_reason_test_operational_widgets';

    protected $fillable = ['name'];
}

/**
 * An Operational-tier parent with a Financial-tier cascade child — proves
 * a Financial-tier child swept into a cascade still requires the
 * PARENT'S OWN call to go through deleteWithReason(), since
 * DeletionReasonContext stays open for the whole cascaded transaction.
 */
#[Audited(AuditTier::Operational)]
final class DeletionReasonTestParent extends EloquentModel implements SoftDeletable
{
    use SoftDeletes;

    protected $table = 'deletion_reason_test_parents';

    protected $fillable = ['name'];

    /** @var array<int, string> */
    protected array $cascadeDeletes = ['children'];

    public function children(): HasMany
    {
        return $this->hasMany(DeletionReasonTestFinancialChild::class, 'parent_id');
    }
}

#[Audited(AuditTier::Financial)]
final class DeletionReasonTestFinancialChild extends EloquentModel implements SoftDeletable
{
    use SoftDeletes;

    protected $table = 'deletion_reason_test_financial_children';

    protected $fillable = ['parent_id', 'name'];
}

beforeEach(function (): void {
    Schema::create('deletion_reason_test_financial_widgets', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
        $table->softDeletes();
        $table->unsignedBigInteger('deleted_by')->nullable();
    });

    Schema::create('deletion_reason_test_operational_widgets', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
        $table->softDeletes();
        $table->unsignedBigInteger('deleted_by')->nullable();
    });

    Schema::create('deletion_reason_test_parents', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
        $table->softDeletes();
        $table->unsignedBigInteger('deleted_by')->nullable();
    });

    Schema::create('deletion_reason_test_financial_children', function ($table): void {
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
    Schema::dropIfExists('deletion_reason_test_financial_children');
    Schema::dropIfExists('deletion_reason_test_parents');
    Schema::dropIfExists('deletion_reason_test_operational_widgets');
    Schema::dropIfExists('deletion_reason_test_financial_widgets');
});

test('a bare delete() on a Financial-tier model throws MissingDeletionReasonException', function (): void {
    $widget = DeletionReasonTestFinancialWidget::query()->create(['name' => 'Invoice']);

    expect(fn () => $widget->delete())->toThrow(MissingDeletionReasonException::class);
    expect($widget->fresh()->trashed())->toBeFalse();
});

test('deleteWithReason() succeeds and the reason lands on the audit row', function (): void {
    $widget = DeletionReasonTestFinancialWidget::query()->create(['name' => 'Invoice']);

    $widget->deleteWithReason('Duplicate entry, vendor refunded in cash');

    expect($widget->fresh()->trashed())->toBeTrue();

    $audit = Audit::query()
        ->where('subject_type', DeletionReasonTestFinancialWidget::class)
        ->where('subject_id', $widget->id)
        ->where('event', 'deleted')
        ->latest('id')
        ->first();

    expect($audit->reason)->toBe('Duplicate entry, vendor refunded in cash');
});

test('a bare delete() on an Operational-tier model does not throw', function (): void {
    $widget = DeletionReasonTestOperationalWidget::query()->create(['name' => 'Schedule']);

    $widget->delete();

    expect($widget->fresh()->trashed())->toBeTrue();
});

test('a Financial-tier cascade child under a non-Financial parent still requires the parent to use deleteWithReason()', function (): void {
    $parent = DeletionReasonTestParent::query()->create(['name' => 'Parent']);
    $child = $parent->children()->create(['name' => 'Financial child']);

    expect(fn () => $parent->delete())->toThrow(MissingDeletionReasonException::class);
    expect($parent->fresh()->trashed())->toBeFalse()
        ->and($child->fresh()->trashed())->toBeFalse();

    $parent->deleteWithReason('Whole order cancelled by the vendor');

    expect($parent->fresh()->trashed())->toBeTrue()
        ->and($child->fresh()->trashed())->toBeTrue();

    $childAudit = Audit::query()
        ->where('subject_type', DeletionReasonTestFinancialChild::class)
        ->where('subject_id', $child->id)
        ->where('event', 'deleted')
        ->latest('id')
        ->first();

    expect($childAudit->reason)->toBe('Whole order cancelled by the vendor');
});
