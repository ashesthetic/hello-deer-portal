<?php

declare(strict_types=1);

namespace Modules\Entry\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Attributes\Audited;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;

/**
 * A cascade child of DailyEntry (see DailyEntry::$cascadeDeletes) — one
 * row per shift number entered, arbitrary count. See this table's own
 * migration docblock.
 *
 * @property int $daily_entry_id
 * @property string $shift_number
 * @property int $sort_order
 */
#[Audited(AuditTier::Financial)]
final class DailyEntryShift extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'daily_entry_id',
        'shift_number',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * ->withTrashed() — the standard display-relation fix (see
     * .claude/rules/soft-deletes.md): a shift row still shows its
     * parent entry's business date even if the entry itself is trashed
     * (e.g. while viewing an audit-history diff after deletion).
     */
    public function dailyEntry(): BelongsTo
    {
        return $this->belongsTo(DailyEntry::class)->withTrashed();
    }
}
