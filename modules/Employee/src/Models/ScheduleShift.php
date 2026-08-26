<?php

declare(strict_types=1);

namespace Modules\Employee\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\PlainDateCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\Support\AppDate;

/**
 * A single employee's shift on a Schedule, for one day. starts_at/
 * ends_at are wall-clock intentions (plain TIME columns), never an
 * instant — see .claude/rules/datetime.md's "scheduled times" section,
 * this module is its worked example.
 *
 * crossesMidnight()/durationMinutes()/formatRange() are all derived,
 * never stored: a stored "is_overnight" boolean can disagree with the
 * times it actually describes (an edit that changes ends_at without
 * remembering to flip the flag); a derived one structurally cannot.
 *
 * @property int $id
 * @property int $store_id
 * @property int $schedule_id
 * @property int $user_id
 * @property-read CarbonImmutable $shift_date
 * @property-write DateTimeInterface|string $shift_date PlainDateCast's set() accepts either — see that cast's own docblock for why 'date'/'date:Y-m-d' can't be used here instead.
 * @property string $starts_at
 * @property string $ends_at
 * @property string|null $notes
 */
#[Audited(AuditTier::Operational)]
final class ScheduleShift extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'schedule_id',
        'user_id',
        'shift_date',
        'starts_at',
        'ends_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // PlainDateCast, not Laravel's own 'date' — see
            // Modules\Core\Casts\PlainDateCast's own docblock, and
            // Schedule::casts()'s matching comment.
            'shift_date' => PlainDateCast::class,
        ];
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    /**
     * ->withTrashed() — the deactivated-employee edge case (Phase 3):
     * a shift already on the schedule keeps rendering the employee's
     * name even after they've since been soft-deleted, never a null-
     * name crash. A *deactivated but not deleted* employee (the far
     * more common case — see Question 3 in Phase 1's plan) doesn't even
     * need this: only a genuinely deleted User record does.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * True when ends_at is earlier than or equal to starts_at — the
     * shift spans midnight. Equal times (a 24-hour shift) count as
     * crossing too, per the brief's own definition.
     */
    public function crossesMidnight(): bool
    {
        return $this->secondsSinceMidnight($this->ends_at) <= $this->secondsSinceMidnight($this->starts_at);
    }

    /**
     * ends_at - starts_at, plus 24h when crossesMidnight(). Clock
     * duration, not elapsed time — on the DST fall-back/spring-forward
     * night these genuinely differ by an hour; ScheduleValidator (Phase
     * 3) is what warns about that, this method always answers "what the
     * clock says", which is what a schedule is written in.
     */
    public function durationMinutes(): int
    {
        $startSeconds = $this->secondsSinceMidnight($this->starts_at);
        $endSeconds = $this->secondsSinceMidnight($this->ends_at);

        $diffSeconds = $endSeconds - $startSeconds;

        if ($this->crossesMidnight()) {
            $diffSeconds += 24 * 3600;
        }

        return intdiv($diffSeconds, 60);
    }

    /**
     * "10:00pm – 6:30am" — lowercase, en-dash-separated, matching
     * .claude/rules/datetime.md's format table exactly (this is
     * AppDate::timeRange(), not a hand-rolled format). Does not itself
     * carry an overnight "+1" marker — that's a visual badge a view
     * renders alongside this string when crossesMidnight() is true, not
     * part of the text itself.
     */
    public function formatRange(): string
    {
        return AppDate::timeRange($this->starts_at, $this->ends_at);
    }

    /**
     * A TIME column round-trips as "H:i:s" from MySQL but this also
     * tolerates a bare "H:i" (e.g. a freshly-set, not-yet-persisted
     * attribute) so these methods work identically before and after a
     * save.
     */
    private function secondsSinceMidnight(string $time): int
    {
        [$hours, $minutes, $seconds] = array_pad(explode(':', $time), 3, '0');

        return ((int) $hours * 3600) + ((int) $minutes * 60) + (int) $seconds;
    }
}
