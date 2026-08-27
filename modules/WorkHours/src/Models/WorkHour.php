<?php

declare(strict_types=1);

namespace Modules\WorkHours\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\DurationCast;
use Modules\Core\Casts\PlainDateCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\ValueObjects\Duration;
use Modules\WorkHours\Enums\WorkHourSource;

/**
 * One employee's total worked minutes for one day — see this table's
 * own migration docblock for work_date's plain-calendar-date reasoning
 * and schedule_id's provenance-only (never joined for display)
 * treatment.
 *
 * @property int $store_id
 * @property int $user_id
 * @property CarbonImmutable $work_date
 * @property Duration $worked_minutes
 * @property Duration|null $scheduled_minutes
 * @property WorkHourSource $source
 * @property int|null $schedule_id
 * @property Carbon|null $adjusted_at
 * @property int|null $adjusted_by
 * @property string|null $notes
 */
#[Audited(AuditTier::Financial)]
final class WorkHour extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'user_id',
        'work_date',
        'worked_minutes',
        'scheduled_minutes',
        'source',
        'schedule_id',
        'adjusted_at',
        'adjusted_by',
        'notes',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'work_date' => PlainDateCast::class,
            'worked_minutes' => DurationCast::class,
            'scheduled_minutes' => DurationCast::class,
            'source' => WorkHourSource::class,
            'adjusted_at' => 'datetime',
        ];
    }

    /**
     * Display relation — a deactivated (but not deleted) employee's row
     * must keep rendering the employee's name, and a genuinely
     * soft-deleted user still must too, per .claude/rules/soft-deletes.md.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function adjuster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    /**
     * True once this row has been hand-corrected — independent of
     * source, since a Schedule-pushed row can still legitimately carry
     * its provenance after being edited. This is the flag a second push
     * reads to decide whether to skip a row, never source alone.
     */
    public function isAdjusted(): bool
    {
        return $this->adjusted_at !== null;
    }

    /**
     * worked minus scheduled, null when nothing was scheduled that day
     * (a manual-only row, or a push that predates this column). Built
     * on Duration, never raw ints, per .claude/rules/quantities.md.
     */
    public function varianceMinutes(): ?int
    {
        if ($this->scheduled_minutes === null) {
            return null;
        }

        return $this->worked_minutes->subtract($this->scheduled_minutes)->minutes();
    }
}
