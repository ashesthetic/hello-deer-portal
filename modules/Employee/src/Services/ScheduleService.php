<?php

declare(strict_types=1);

namespace Modules\Employee\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\Service;
use Modules\Core\Support\AppDate;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\DTOs\CopyWeekResult;
use Modules\Employee\DTOs\ScheduleValidationResult;
use Modules\Employee\Enums\ScheduleStatus;
use Modules\Employee\Exceptions\DuplicateScheduleWeekException;
use Modules\Employee\Exceptions\ScheduleValidationException;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Models\ScheduleShift;
use Modules\Employee\Support\ScheduleTime;
use Modules\Users\Contracts\ActiveEmployeeReader;

/**
 * One transaction, one save — StampCorrelationId middleware has already
 * stamped one correlation_id for the whole request before any of this
 * runs (see .claude/rules/soft-deletes.md's "Cascades" section and
 * Modules\FuelVolume\Services\FuelVolumeEntryService's own docblock for
 * the same reasoning) — nothing here manages a correlation ID itself.
 *
 * @phpstan-import-type ScheduleShiftRow from ScheduleValidator
 */
final class ScheduleService extends Service
{
    public function __construct(
        private readonly ScheduleValidator $validator,
        private readonly ActiveEmployeeReader $employees,
    ) {}

    /**
     * Refuses a duplicate (store_id, week_start_date) — a friendlier,
     * earlier version of the DB's own composite uniqueness constraint,
     * the same pattern every other module's duplicate-date check
     * already uses (see ValidatesDailyEntryFields::
     * withDuplicateBusinessDateCheck()). BelongsToStore auto-scopes the
     * existence check and auto-fills store_id on create, so neither is
     * handled here explicitly.
     */
    public function createWeek(ScheduleWeek $week, int $createdBy): Schedule
    {
        $exists = Schedule::query()
            ->where('week_start_date', $week->startDate->toDateString())
            ->exists();

        if ($exists) {
            throw new DuplicateScheduleWeekException("A schedule for the week of {$week->label()} already exists.");
        }

        return Schedule::query()->create([
            'week_start_date' => $week->startDate,
            'status' => ScheduleStatus::Draft,
            'created_by' => $createdBy,
        ]);
    }

    /**
     * Validates first — a save with hard errors writes nothing at all,
     * never partially. On success: upserts rows matched by id, deletes
     * rows no longer present, all inside one transaction. Deletion goes
     * through each ScheduleShift instance individually (never a bulk
     * query-builder delete), so the global audit listener sees every
     * removed row — see .claude/rules/auditing.md's bulk-op ban.
     *
     * @param  Collection<int, ScheduleShiftRow>  $shifts
     */
    public function saveShifts(Schedule $schedule, Collection $shifts, int $actorId): ScheduleValidationResult
    {
        $result = $this->validator->validate($schedule, $shifts);

        if (! $result->isValid()) {
            return $result;
        }

        DB::transaction(function () use ($schedule, $shifts, $actorId): void {
            $kept = [];

            foreach ($shifts as $row) {
                $id = $row['id'] ?? null;

                $shift = $id !== null ? $schedule->shifts()->where('id', $id)->first() : null;
                $shift ??= new ScheduleShift(['schedule_id' => $schedule->id]);

                // Re-normalized here, not just trusted from the caller
                // — the validator normalizes starts_at/ends_at purely
                // for its own checks and never hands the normalized
                // rows back, so this is the actual write path's own
                // floor. Already-valid input (this method only reaches
                // here after validate() passed) always normalizes
                // cleanly; ?? falls back to the raw value only as a
                // last-resort, unreachable in practice.
                $shift->schedule_id = $schedule->id;
                $shift->user_id = $row['user_id'];
                $shift->shift_date = $row['shift_date'];
                $shift->starts_at = ScheduleTime::normalize($row['starts_at']) ?? $row['starts_at'];
                $shift->ends_at = ScheduleTime::normalize($row['ends_at']) ?? $row['ends_at'];
                $shift->notes = $row['notes'] ?? null;
                $shift->save();

                $kept[] = $shift->id;
            }

            $schedule->shifts()
                ->whereNotIn('id', $kept)
                ->get()
                ->each(fn (ScheduleShift $shift): ?bool => $shift->delete());

            $schedule->update(['updated_by' => $actorId]);
        });

        return $result;
    }

    /**
     * Copies every shift from $source onto the matching weekday of
     * $target (day-offset-from-Monday preserved, so an overnight shift
     * keeps its exact starts_at/ends_at unchanged — it's still overnight
     * on the new week too), skipping employees no longer active and
     * reporting what was skipped rather than doing so quietly.
     */
    public function copyFromWeek(Schedule $source, Schedule $target, int $actorId): CopyWeekResult
    {
        $copied = 0;
        $skipped = [];

        DB::transaction(function () use ($source, $target, $actorId, &$copied, &$skipped): void {
            $sourceWeek = ScheduleWeek::for($source->week_start_date);
            $targetWeek = ScheduleWeek::for($target->week_start_date);

            foreach ($source->shifts()->get() as $shift) {
                if (! $this->employees->isActive($shift->user_id)) {
                    $skipped[] = $shift->user_id;

                    continue;
                }

                // Matched by position in the week (0 = Monday .. 6 =
                // Sunday), not by a diffInDays() sign that's easy to get
                // backwards — reuses ScheduleWeek's own day list on both
                // ends rather than re-deriving the offset by hand.
                $dayOffset = 0;

                foreach ($sourceWeek->days() as $index => $day) {
                    if ($day->isSameDay($shift->shift_date)) {
                        $dayOffset = $index;

                        break;
                    }
                }

                $newDate = $targetWeek->days()[$dayOffset];

                ScheduleShift::query()->create([
                    'schedule_id' => $target->id,
                    'user_id' => $shift->user_id,
                    'shift_date' => $newDate,
                    'starts_at' => $shift->starts_at,
                    'ends_at' => $shift->ends_at,
                    'notes' => $shift->notes,
                ]);

                $copied++;
            }

            $target->update(['updated_by' => $actorId]);
        });

        return new CopyWeekResult($copied, array_values(array_unique($skipped)));
    }

    /**
     * Refuses to publish a week with hard validation errors — this is a
     * real backend guarantee, not just a Phase 4 UI nicety a crafted
     * request could bypass. Publishing with warnings is allowed, per
     * the brief.
     */
    public function publish(Schedule $schedule, int $publishedBy): void
    {
        $shifts = $schedule->shifts()->get()->map(fn (ScheduleShift $s): array => [
            'id' => $s->id,
            'user_id' => $s->user_id,
            'shift_date' => $s->shift_date->toDateString(),
            'starts_at' => $s->starts_at,
            'ends_at' => $s->ends_at,
            'notes' => $s->notes,
        ]);

        $result = $this->validator->validate($schedule, $shifts);

        if (! $result->isValid()) {
            throw new ScheduleValidationException('This week has validation errors and cannot be published.', $result);
        }

        $schedule->update([
            'status' => ScheduleStatus::Published,
            'published_at' => AppDate::now(),
            'published_by' => $publishedBy,
        ]);
    }

    public function unpublish(Schedule $schedule): void
    {
        $schedule->update([
            'status' => ScheduleStatus::Draft,
            'published_at' => null,
            'published_by' => null,
        ]);
    }

    /**
     * Soft-deletes every shift under one correlation ID. Each row goes
     * through its own model instance (never a bulk query-builder
     * delete), so the global audit listener sees every one — see
     * .claude/rules/auditing.md's bulk-op ban.
     */
    public function clearWeek(Schedule $schedule): void
    {
        DB::transaction(function () use ($schedule): void {
            $schedule->shifts()->get()->each(fn (ScheduleShift $shift): ?bool => $shift->delete());
        });
    }
}
