<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Concerns\SoftDeletes;

/**
 * The two halves of the display-relation convention in
 * .claude/rules/soft-deletes.md: a display belongsTo() still resolves a
 * trashed parent, while a plain selection-list query for a NEW record
 * never offers one.
 */
final class WithTrashedDisplayRelationTestVendor extends EloquentModel
{
    use SoftDeletes;

    protected $table = 'with_trashed_display_relation_test_vendors';

    protected $fillable = ['name'];
}

final class WithTrashedDisplayRelationTestInvoice extends EloquentModel
{
    use SoftDeletes;

    protected $table = 'with_trashed_display_relation_test_invoices';

    protected $fillable = ['vendor_id'];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(WithTrashedDisplayRelationTestVendor::class, 'vendor_id')->withTrashed();
    }
}

beforeEach(function (): void {
    Schema::create('with_trashed_display_relation_test_vendors', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
        $table->softDeletes();
        $table->unsignedBigInteger('deleted_by')->nullable();
    });

    Schema::create('with_trashed_display_relation_test_invoices', function ($table): void {
        $table->id();
        $table->foreignId('vendor_id');
        $table->timestamps();
        $table->softDeletes();
        $table->unsignedBigInteger('deleted_by')->nullable();
    });
});

afterEach(function (): void {
    Schema::dropIfExists('with_trashed_display_relation_test_invoices');
    Schema::dropIfExists('with_trashed_display_relation_test_vendors');
});

test('a display belongsTo() still resolves a trashed parent', function (): void {
    $vendor = WithTrashedDisplayRelationTestVendor::query()->create(['name' => 'Acme Supply']);
    $invoice = WithTrashedDisplayRelationTestInvoice::query()->create(['vendor_id' => $vendor->id]);

    $vendor->delete();

    expect($invoice->fresh()->vendor)->not->toBeNull()
        ->and($invoice->fresh()->vendor->name)->toBe('Acme Supply');
});

test('a plain selection-list query for a new record excludes trashed rows', function (): void {
    $active = WithTrashedDisplayRelationTestVendor::query()->create(['name' => 'Active Vendor']);
    $trashed = WithTrashedDisplayRelationTestVendor::query()->create(['name' => 'Trashed Vendor']);
    $trashed->delete();

    $selectable = WithTrashedDisplayRelationTestVendor::query()->pluck('name');

    expect($selectable)->toContain('Active Vendor')->not->toContain('Trashed Vendor');
});
