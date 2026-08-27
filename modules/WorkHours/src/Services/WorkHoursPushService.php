<?php

declare(strict_types=1);

namespace Modules\WorkHours\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\Service;
use Modules\Core\Support\AppDate;
use Modules\Core\Support\DeletionReasonContext;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\Contracts\ScheduleHoursReader;
use Modules\WorkHours\DTOs\WorkHoursPushPlanEntry;
use Modules\WorkHours\DTOs\WorkHoursPushResult;
use Modules\WorkHours\Enums\WorkHourSource;
use Modules\WorkHours\Enums\WorkHoursPushOutcome;
use Modules\WorkHours\Exceptions\WorkHoursPushException;
use Modules\WorkHours\Models\WorkHour;

/**
 * preview()/apply() share one buildPlan() — the confirmation screen
 * shows exactly what apply() is about to do, never a separate
 * approximation of it. See .claude/rules/derived-records.md for the
 * "never regenerate over a hand adjustment without an explicit, audited
 * override" rule this whole service exists to enforce.
 */
final class WorkHoursPushService extends Service
{
    public function __construct(
        private readonly ScheduleHoursReader $scheduleHours,
    ) {}

    /**
     * @param  list<array{user_id: int, date: string}>  $pairs
     * @return list<WorkHoursPushPlanEntry>
     */
    public function preview(int $scheduleId, array $pairs): array
    {
        return $this->buildPlan($scheduleId, $pairs);
    }

    /**
     * One transaction. StampCorrelationId middleware has already
     * stamped one correlation_id for the whole request before this ever
     * runs (.claude/rules/soft-deletes.md's "Cascades" section) — every
     * row this writes shares it automatically.
     *
     * @param  list<array{user_id: int, date: string}>  $pairs
     */
    public function apply(int $scheduleId, array $pairs, bool $overrideAdjusted = false): WorkHoursPushResult
    {
        $plan = $this->buildPlan($scheduleId, $pairs);
        $actorId = Auth::id();
        $actorName = Auth::user()->name;

        /** @var array<string, int> $counts */
        $counts = array_fill_keys(
            array_map(static fn (WorkHoursPushOutcome $outcome): string => $outcome->value, WorkHoursPushOutcome::cases()),
            0,
        );

        DB::transaction(function () use ($plan, $overrideAdjusted, $actorId, $actorName, $scheduleId, &$counts): void {
            foreach ($plan as $entry) {
                $counts[$entry->outcome->value]++;

                match ($entry->outcome) {
                    WorkHoursPushOutcome::Create => $this->createRow($scheduleId, $entry, $actorId),
                    WorkHoursPushOutcome::Update => $this->refreshRow($scheduleId, $entry, $actorId),
                    WorkHoursPushOutcome::SkippedAdjusted => $overrideAdjusted
                        ? $this->overrideRow($scheduleId, $entry, $actorId, $actorName)
                        : null,
                    // Unchanged/SkippedNoShifts/SkippedFuture: nothing to
                    // write — this is what keeps a repeat push with no
                    // real changes silent (no row touched, no audit row,
                    // per the brief's own idempotency requirement).
                    default => null,
                };
            }
        });

        return new WorkHoursPushResult($counts, $overrideAdjusted);
    }

    /**
     * @param  list<array{user_id: int, date: string}>  $pairs
     * @return list<WorkHoursPushPlanEntry>
     */
    private function buildPlan(int $scheduleId, array $pairs): array
    {
        // Dedupe by (user_id, date) — the schedule page's day-header and
        // employee-row select-all checkboxes can both cover the same
        // cell, and processing the same pair twice in apply() would
        // trip the unique constraint on the second write.
        $deduped = [];

        foreach ($pairs as $pair) {
            $deduped["{$pair['user_id']}:{$pair['date']}"] = $pair;
        }

        $pairs = array_values($deduped);

        if ($pairs === []) {
            return [];
        }

        $window = $this->scheduleHours->scheduleWindow($scheduleId);

        if ($window === null) {
            throw new WorkHoursPushException("Schedule [{$scheduleId}] does not exist.");
        }

        if (! $window->isPublished) {
            throw new WorkHoursPushException('Only a published schedule can be pushed to Work Hours.');
        }

        $week = ScheduleWeek::for($window->weekStartDate);

        foreach ($pairs as $pair) {
            if (! $week->contains($pair['date'])) {
                throw new WorkHoursPushException("Date [{$pair['date']}] falls outside schedule [{$scheduleId}]'s own week.");
            }
        }

        $today = AppDate::today()->toDateString();
        $scheduledMinutes = $this->scheduleHours->scheduledMinutesFor($scheduleId, $pairs);

        $userIds = array_values(array_unique(array_column($pairs, 'user_id')));
        $dates = array_values(array_unique(array_column($pairs, 'date')));

        // withTrashed() — a genuinely deleted employee's name still has
        // to render in the confirmation screen, same reasoning as every
        // other display-only user lookup in this app.
        $employeeNames = User::query()->withTrashed()->whereIn('id', $userIds)->pluck('name', 'id');

        // Only active rows matter for the create/update/adjusted
        // decision below — a soft-deleted row for this (user, date) is
        // not "existing" as far as a push is concerned; a fresh push
        // creates a new active row alongside it, the same as any other
        // soft-delete-then-recreate case in this app.
        $existingRows = WorkHour::query()
            ->whereIn('user_id', $userIds)
            ->whereIn('work_date', $dates)
            ->get()
            ->keyBy(static fn (WorkHour $row): string => "{$row->user_id}:{$row->work_date->toDateString()}");

        $entries = [];

        foreach ($pairs as $pair) {
            $key = "{$pair['user_id']}:{$pair['date']}";
            $existing = $existingRows->get($key);
            $existingMinutes = $existing?->worked_minutes->minutes();
            $incomingMinutes = $scheduledMinutes[$key] ?? null;
            $employeeName = $employeeNames[$pair['user_id']] ?? "User #{$pair['user_id']}";

            $entries[] = match (true) {
                $pair['date'] > $today => new WorkHoursPushPlanEntry($pair['user_id'], $employeeName, $pair['date'], WorkHoursPushOutcome::SkippedFuture, $existingMinutes, $incomingMinutes),
                $incomingMinutes === null => new WorkHoursPushPlanEntry($pair['user_id'], $employeeName, $pair['date'], WorkHoursPushOutcome::SkippedNoShifts, $existingMinutes, null),
                $existing === null => new WorkHoursPushPlanEntry($pair['user_id'], $employeeName, $pair['date'], WorkHoursPushOutcome::Create, null, $incomingMinutes),
                $existing->isAdjusted() => new WorkHoursPushPlanEntry($pair['user_id'], $employeeName, $pair['date'], WorkHoursPushOutcome::SkippedAdjusted, $existingMinutes, $incomingMinutes),
                $existingMinutes === $incomingMinutes => new WorkHoursPushPlanEntry($pair['user_id'], $employeeName, $pair['date'], WorkHoursPushOutcome::Unchanged, $existingMinutes, $incomingMinutes),
                default => new WorkHoursPushPlanEntry($pair['user_id'], $employeeName, $pair['date'], WorkHoursPushOutcome::Update, $existingMinutes, $incomingMinutes),
            };
        }

        return $entries;
    }

    private function createRow(int $scheduleId, WorkHoursPushPlanEntry $entry, ?int $actorId): void
    {
        WorkHour::query()->create([
            'user_id' => $entry->userId,
            'work_date' => $entry->date,
            'worked_minutes' => $entry->incomingMinutes,
            'scheduled_minutes' => $entry->incomingMinutes,
            'source' => WorkHourSource::Schedule,
            'schedule_id' => $scheduleId,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }

    private function refreshRow(int $scheduleId, WorkHoursPushPlanEntry $entry, ?int $actorId): void
    {
        WorkHour::query()
            ->where('user_id', $entry->userId)
            ->where('work_date', $entry->date)
            ->first()
            ?->update([
                'worked_minutes' => $entry->incomingMinutes,
                'scheduled_minutes' => $entry->incomingMinutes,
                'source' => WorkHourSource::Schedule,
                'schedule_id' => $scheduleId,
                'updated_by' => $actorId,
            ]);
    }

    /**
     * A hand-adjusted row overwritten via the explicit override opt-in
     * — see .claude/rules/derived-records.md. The override is recorded
     * on the resulting audit row's own `reason` column: deliberately
     * reusing Modules\Core\Support\DeletionReasonContext, whose write()
     * call already threads a reason through for every event type, not
     * only deletes, despite the class's name (see that class's own
     * docblock) — a second, near-identical context class would only
     * duplicate it. Never the user-facing `notes` column, so a
     * system-generated note never mixes with a human's own free text.
     * adjusted_at/adjusted_by are cleared — the row is push-authoritative
     * again, no longer flagged as a protected hand correction.
     */
    private function overrideRow(int $scheduleId, WorkHoursPushPlanEntry $entry, ?int $actorId, string $actorName): void
    {
        $workHour = WorkHour::query()
            ->where('user_id', $entry->userId)
            ->where('work_date', $entry->date)
            ->first();

        if ($workHour === null) {
            return;
        }

        $reason = sprintf(
            'Overridden via schedule push by %s — was hand-adjusted (previous value: %d min).',
            $actorName,
            $entry->existingMinutes ?? 0,
        );

        app(DeletionReasonContext::class)->withReason(
            $reason,
            fn () => $workHour->update([
                'worked_minutes' => $entry->incomingMinutes,
                'scheduled_minutes' => $entry->incomingMinutes,
                'source' => WorkHourSource::Schedule,
                'schedule_id' => $scheduleId,
                'adjusted_at' => null,
                'adjusted_by' => null,
                'updated_by' => $actorId,
            ]),
        );
    }
}
