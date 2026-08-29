<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Attributes\Audited;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Exceptions\MissingDeletionReasonException;
use Modules\Core\Models\Model as CoreModel;
use Modules\Core\Models\Store;

/**
 * A throwaway Financial-tier fixture model — reproduces exactly the
 * bug TransactionSafetyNet exists to close, without depending on any
 * real module. See that class's own docblock for the full mechanism.
 */
#[Audited(AuditTier::Financial)]
final class TransactionSafetyNetTestRecord extends CoreModel implements SoftDeletable
{
    use SoftDeletes;

    protected $table = 'transaction_safety_net_test_records';

    protected $fillable = ['store_id', 'code'];
}

beforeEach(function (): void {
    Schema::create('transaction_safety_net_test_records', function ($table): void {
        $table->id();
        $table->foreignId('store_id');
        $table->string('code')->unique();
        $table->timestamps();
        $table->softDeletes();
        $table->foreignId('deleted_by')->nullable();
    });

    $this->store = Store::factory()->create();
    $this->actingAs(User::factory()->create(['store_id' => $this->store->id]));
    $this->levelBefore = DB::transactionLevel();
});

afterEach(function (): void {
    Schema::dropIfExists('transaction_safety_net_test_records');
});

test('a failed create on a Financial-tier model does not leave the connection transaction level elevated', function (): void {
    TransactionSafetyNetTestRecord::query()->create(['store_id' => $this->store->id, 'code' => 'dup']);

    try {
        TransactionSafetyNetTestRecord::query()->create(['store_id' => $this->store->id, 'code' => 'dup']);
    } catch (QueryException) {
        // Expected — the unique constraint violation itself.
    }

    expect(DB::transactionLevel())->toBe($this->levelBefore);
});

test('an outer DB::transaction() fully rolls back when a Financial-tier create fails partway through it — the bug this class fixes', function (): void {
    TransactionSafetyNetTestRecord::query()->create(['store_id' => $this->store->id, 'code' => 'existing']);

    expect(fn () => DB::transaction(function (): void {
        // This first write succeeds on its own — before the fix, this
        // is exactly the write that stayed silently in effect despite
        // the transaction as a whole being expected to roll back.
        TransactionSafetyNetTestRecord::query()->create(['store_id' => $this->store->id, 'code' => 'should-not-survive']);

        // This one fails — duplicate 'code'.
        TransactionSafetyNetTestRecord::query()->create(['store_id' => $this->store->id, 'code' => 'existing']);
    }))->toThrow(QueryException::class);

    expect(TransactionSafetyNetTestRecord::query()->where('code', 'should-not-survive')->exists())->toBeFalse()
        ->and(DB::transactionLevel())->toBe($this->levelBefore);
});

test('a bare delete() on a Financial-tier model still throws MissingDeletionReasonException, and leaves no dangling transaction', function (): void {
    $record = TransactionSafetyNetTestRecord::query()->create(['store_id' => $this->store->id, 'code' => 'a']);

    expect(fn () => $record->delete())->toThrow(MissingDeletionReasonException::class)
        ->and(DB::transactionLevel())->toBe($this->levelBefore);
});

test('deleteWithReason() still succeeds normally, and restore() still works, after the safety net is added', function (): void {
    $record = TransactionSafetyNetTestRecord::query()->create(['store_id' => $this->store->id, 'code' => 'a']);

    $record->deleteWithReason('test');
    expect($record->fresh()->trashed())->toBeTrue();

    $record->restore();
    expect($record->fresh()->trashed())->toBeFalse()
        ->and(DB::transactionLevel())->toBe($this->levelBefore);
});
