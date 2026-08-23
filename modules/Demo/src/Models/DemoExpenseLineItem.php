<?php

declare(strict_types=1);

namespace Modules\Demo\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\MoneyCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;

/**
 * A cascade child of DemoExpense (see DemoExpense::$cascadeDeletes) —
 * Financial-tier itself, which demonstrates that a deletion reason set on
 * the parent's ->deleteWithReason() call carries through to a cascaded
 * child's own audit row, since Modules\Core\Support\DeletionReasonContext
 * stays open for the whole cascaded transaction. See
 * .claude/rules/soft-deletes.md.
 *
 * expense() chains ->withTrashed() — the standard display-relation fix:
 * a line item still shows its parent expense's vendor name even after
 * the expense itself is trashed.
 */
#[Audited(AuditTier::Financial)]
final class DemoExpenseLineItem extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'demo_expense_id',
        'description',
        'amount_cents',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => MoneyCast::class,
        ];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(DemoExpense::class, 'demo_expense_id')->withTrashed();
    }
}
