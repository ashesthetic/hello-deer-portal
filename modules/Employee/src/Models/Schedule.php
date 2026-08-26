<?php

declare(strict_types=1);

namespace Modules\Employee\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\PlainDateCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Employee\Enums\ScheduleStatus;

/**
 * One row per (store_id, week_start_date) — a store's weekly staff
 * schedule. week_start_date is always the Monday of the week it
 * represents; the saving() guard below is defence-in-depth, not the
 * primary check — StoreScheduleRequest/UpdateScheduleRequest (Phase 3)
 * validate this on real user input, this guard exists so a
 * programmer error (a service/seeder/factory passing a non-Monday date)
 * fails loudly instead of corrupting a week's data silently. Always
 * build week_start_date through Modules\Core\ValueObjects\ScheduleWeek,
 * never by hand.
 *
 * Not audited as Financial: a schedule is not a money record — it
 * becomes one when payroll reads it, which is not this module (see the
 * brief's own reasoning).
 *
 * @property int $id
 * @property int $store_id
 * @property CarbonImmutable|null $week_start_date Only null transiently, before
 *                                                 a first save — the DB column itself is NOT NULL. Typed nullable
 *                                                 here because the saving() guard below has to check a
 *                                                 not-yet-validated in-memory instance, which genuinely can have this
 *                                                 unset.
 * @property ScheduleStatus $status
 * @property Carbon|null $published_at
 * @property int|null $published_by
 * @property string|null $notes
 * @property int $created_by
 * @property int|null $updated_by
 */
#[Audited(AuditTier::Operational)]
final class Schedule extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    /**
     * One correlation ID per save — restoring a schedule restores every
     * shift trashed under the same operation, never a shift trashed
     * separately/earlier on its own. See .claude/rules/soft-deletes.md.
     */
    protected array $cascadeDeletes = ['shifts'];

    protected $fillable = [
        'store_id',
        'week_start_date',
        'status',
        'published_at',
        'published_by',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected static function booted(): void
    {
        self::saving(function (self $schedule): void {
            $weekStart = $schedule->week_start_date;

            if ($weekStart !== null && $weekStart->dayOfWeekIso !== 1) {
                throw new InvalidArgumentException(
                    "Schedule::week_start_date must be a Monday, got [{$weekStart->toDateString()}]. Build it through Modules\\Core\\ValueObjects\\ScheduleWeek."
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // PlainDateCast, not Laravel's own 'date'/'date:Y-m-d' —
            // see that cast's own docblock: the built-in cast still
            // serializes through the connection's full datetime format
            // on write regardless of the cast name or format modifier,
            // which SQLite (this app's test connection) stores
            // verbatim, breaking an exact-string lookup like
            // ScheduleService::createWeek()'s duplicate check.
            'week_start_date' => PlainDateCast::class,
            'status' => ScheduleStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<ScheduleShift, $this>
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(ScheduleShift::class);
    }

    /**
     * ->withTrashed() — the standard display-relation fix
     * (.claude/rules/soft-deletes.md): a schedule still shows who
     * created/updated/published it even if that user has since been
     * soft-deleted.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by')->withTrashed();
    }
}
