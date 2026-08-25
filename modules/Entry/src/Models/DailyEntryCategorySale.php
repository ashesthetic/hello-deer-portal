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
 * A cascade child of DailyEntry (see DailyEntry::$cascadeDeletes) — one
 * row per pb_departments category assigned sales on a daily entry, with
 * the department/section snapshot frozen at save time. See this table's
 * own migration docblock for why department_id carries no foreign key
 * and why the snapshot columns exist and are never refreshed.
 *
 * @property string $department_id
 * @property string $department_name_snapshot
 * @property string|null $section_name_snapshot
 * @property Money $sales_cents
 * @property Money $gst_cents
 * @property int $item_count
 */
#[Audited(AuditTier::Financial)]
final class DailyEntryCategorySale extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'daily_entry_id',
        'department_id',
        'department_name_snapshot',
        'department_number_snapshot',
        'section_id_snapshot',
        'section_name_snapshot',
        'sales_cents',
        'gst_cents',
        'item_count',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'section_id_snapshot' => 'integer',
            'sales_cents' => MoneyCast::class,
            'gst_cents' => MoneyCast::class,
            'item_count' => 'integer',
        ];
    }

    public function dailyEntry(): BelongsTo
    {
        return $this->belongsTo(DailyEntry::class)->withTrashed();
    }

    /**
     * The display label for this row's department_id — the frozen
     * department_name_snapshot if the live Department has since been
     * deleted or renumbered (the caller does the
     * DepartmentRepositoryContract::find() lookup; this is a pure
     * formatting helper, same pattern as Section::formatDepartmentLabel()),
     * or "Unknown category (#id)" if even the snapshot is somehow blank.
     */
    public function categoryLabel(?Department $liveDepartment): string
    {
        if ($liveDepartment !== null) {
            return $liveDepartment->description;
        }

        if ($this->department_name_snapshot !== '') {
            return $this->department_name_snapshot;
        }

        return "Unknown category (#{$this->department_id})";
    }
}
