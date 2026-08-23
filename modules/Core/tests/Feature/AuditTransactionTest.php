<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Attributes\Audited;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;

/**
 * Financial-tier: the audit write happens inside the same DB transaction
 * as the model change (Modules\Core\Listeners\AuditEloquentEvents opens
 * one at `saving`, writes the audit row in `created`/`updated`, commits
 * at `saved` — nested via savepoints, so it composes safely with an
 * already-open outer transaction, per .claude/rules/auditing.md).
 */
#[Audited(AuditTier::Financial)]
final class AuditTransactionTestWidget extends EloquentModel
{
    protected $table = 'audit_transaction_test_widgets';

    protected $fillable = ['name'];
}

beforeEach(function (): void {
    Schema::create('audit_transaction_test_widgets', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });

    $this->actingAs(User::factory()->create(['store_id' => Store::factory()->create()->id]));
});

afterEach(function (): void {
    Schema::dropIfExists('audit_transaction_test_widgets');
});

test('a Financial-tier change writes its audit row inside the same transaction', function (): void {
    $widget = AuditTransactionTestWidget::query()->create(['name' => 'Widget']);

    $audit = Audit::query()
        ->where('subject_type', AuditTransactionTestWidget::class)
        ->where('subject_id', $widget->id)
        ->where('event', 'created')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->tier)->toBe(AuditTier::Financial);
});

test('a failed outer transaction rolls back both the model row and its audit row', function (): void {
    $auditCountBefore = Audit::query()->count();

    try {
        DB::transaction(function (): void {
            AuditTransactionTestWidget::query()->create(['name' => 'Doomed']);

            // Simulates something else failing in the same business
            // transaction after the model write — e.g. a sibling row's
            // own save failing. The audit write for the model above
            // happened via a *nested* (savepoint) transaction, opened
            // and committed entirely within this outer one; the outer
            // rollback below has to undo it too, or the audit trail
            // would claim a change happened that the database itself
            // rolled back.
            throw new RuntimeException('simulated downstream failure');
        });
    } catch (RuntimeException) {
        // expected
    }

    expect(AuditTransactionTestWidget::query()->count())->toBe(0)
        ->and(Audit::query()->count())->toBe($auditCountBefore);
});
