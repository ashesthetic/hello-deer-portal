<?php

declare(strict_types=1);

namespace Modules\Demo\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\MoneyCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\Models\Store;

/**
 * The "prove it" model for the universal soft-delete system —
 * Financial-tier, so deleting one requires a reason
 * ($expense->deleteWithReason('...')), and it cascades to its line items
 * on delete/restore. See .claude/rules/soft-deletes.md.
 */
#[Audited(AuditTier::Financial)]
final class DemoExpense extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    /** @var array<int, string> */
    protected array $cascadeDeletes = ['lineItems'];

    protected $fillable = [
        'store_id',
        'vendor_name',
        'amount_cents',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => MoneyCast::class,
        ];
    }

    public function lineItems(): HasMany
    {
        return $this->hasMany(DemoExpenseLineItem::class);
    }

    /**
     * Store lives in Core; allowed cross-module read (docs/adr/0001-module-boundaries.md).
     * Needed for Factory::for()'s relation-name-guessing convention, same as DemoItem::store().
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
