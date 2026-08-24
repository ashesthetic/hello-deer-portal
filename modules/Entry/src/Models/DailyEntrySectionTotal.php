<?php

declare(strict_types=1);

namespace Modules\Entry\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\MoneyCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\ValueObjects\Money;

/**
 * A cascade child of DailyEntry (see DailyEntry::$cascadeDeletes) —
 * fully derived and rewritten from daily_entry_category_sales's
 * snapshot columns inside the same transaction as the parent save. See
 * this table's own migration docblock: the synthetic "Unassigned"
 * bucket is computed for display only and never persisted as a row
 * here.
 *
 * @property Money $sales_cents
 * @property Money $gst_cents
 */
#[Audited(AuditTier::Financial)]
final class DailyEntrySectionTotal extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'daily_entry_id',
        'section_id',
        'section_name_snapshot',
        'sales_cents',
        'gst_cents',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'section_id' => 'integer',
            'sales_cents' => MoneyCast::class,
            'gst_cents' => MoneyCast::class,
        ];
    }

    public function dailyEntry(): BelongsTo
    {
        return $this->belongsTo(DailyEntry::class)->withTrashed();
    }
}
