<?php

declare(strict_types=1);

namespace Modules\Employee\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Enums\Role;
use Modules\Core\Http\Controllers\Controller;
use Modules\Core\Support\AppDate;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\Enums\ScheduleStatus;
use Modules\Employee\Exceptions\DuplicateScheduleWeekException;
use Modules\Employee\Exceptions\ScheduleValidationException;
use Modules\Employee\Http\Requests\CopyScheduleRequest;
use Modules\Employee\Http\Requests\DeleteScheduleRequest;
use Modules\Employee\Http\Requests\StoreScheduleRequest;
use Modules\Employee\Http\Requests\UpdateScheduleRequest;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Models\ScheduleShift;
use Modules\Employee\Services\ScheduleService;
use Modules\Employee\Support\ScheduleTime;
use Modules\Users\Contracts\ActiveEmployeeReader;

/**
 * Thin — validation lives in the form requests, writes in
 * ScheduleService, record-level rules in SchedulePolicy. edit() carries
 * the real Phase 4 grid; index/show/destroy/restore carry Phase 5's.
 */
final class ScheduleController extends Controller
{
    public function __construct(
        private readonly ScheduleService $service,
        private readonly ActiveEmployeeReader $employees,
    ) {}

    /**
     * Newest week first. Status filter is a plain query param
     * (?status=draft|published) — draft is silently dropped for a
     * viewer who can't see drafts at all rather than 403ing on the
     * filter itself, same "the query, not just the policy, hides a
     * draft below manager" shape SchedulePolicy::view()'s own docblock
     * describes. The current week is queried separately for the
     * "this week" pin at the top of the page — it always renders
     * regardless of which page/filter the paginated table below is on.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Schedule::class);

        $canSeeDrafts = Auth::user()?->hasAtLeast(Role::Manager) ?? false;

        $statusFilter = ScheduleStatus::tryFrom($request->string('status')->toString());

        if ($statusFilter === ScheduleStatus::Draft && ! $canSeeDrafts) {
            $statusFilter = null;
        }

        $schedules = Schedule::query()
            ->withDeletedIfRequested()
            ->when(! $canSeeDrafts, fn ($query) => $query->where('status', ScheduleStatus::Published))
            ->when($statusFilter !== null, fn ($query) => $query->where('status', $statusFilter))
            ->withCount('shifts')
            ->orderByDesc('week_start_date')
            ->paginate(20)
            ->withQueryString();

        $currentWeek = ScheduleWeek::current();

        $currentWeekSchedule = Schedule::query()
            ->when(! $canSeeDrafts, fn ($query) => $query->where('status', ScheduleStatus::Published))
            ->where('week_start_date', $currentWeek->startDate->toDateString())
            ->withCount('shifts')
            ->first();

        return view('employee::schedules.index', [
            'schedules' => $schedules,
            'currentWeek' => $currentWeek,
            'currentWeekSchedule' => $currentWeekSchedule,
            'statusFilter' => $statusFilter,
            // Draft isn't just filtered out of the results below manager
            // — the filter control itself must not offer it as an
            // option, or the dropdown alone would suggest draft weeks
            // exist to a viewer who can never see one.
            'statusOptions' => $canSeeDrafts ? ScheduleStatus::cases() : [ScheduleStatus::Published],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Schedule::class);

        $existingWeeks = Schedule::query()
            ->pluck('week_start_date')
            ->map(fn ($date): string => $date->toDateString())
            ->all();

        return view('employee::schedules.create', [
            'weeks' => ScheduleWeek::selectableWindow(),
            'existingWeeks' => $existingWeeks,
        ]);
    }

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        $this->authorize('create', Schedule::class);

        try {
            $schedule = $this->service->createWeek(
                ScheduleWeek::for((string) $request->validated('week_start_date')),
                (int) Auth::id(),
            );
        } catch (DuplicateScheduleWeekException $e) {
            return back()->withInput()->withErrors(['week_start_date' => $e->getMessage()]);
        }

        return redirect()->route('employee.schedules.edit', $schedule)->with('success', 'Schedule created — add shifts below.');
    }

    public function show(Schedule $schedule): View
    {
        $this->authorize('view', $schedule);

        $schedule->load(['shifts' => fn ($query) => $query->orderBy('starts_at'), 'creator', 'publisher']);
        $week = ScheduleWeek::for($schedule->week_start_date);

        return view('employee::schedules.show', [
            'schedule' => $schedule,
            'week' => $week,
            'days' => $week->daysWithLabels(),
            ...$this->buildReadOnlyGrid($schedule, $week),
        ]);
    }

    /**
     * The read-only counterpart to schedule-editor.js's employeeRows —
     * same "one row per employee who has at least one shift this week"
     * shape, grouped by (user_id, date) so a cell with more than one
     * shift (a split shift) still renders every one of them, computed
     * here in PHP once rather than client-side since nothing on this
     * page is interactive. A per-employee weekly total and per-day/
     * grand totals are minute counts only — formatted via
     * AppDate::duration() in the view, never summed or divided in
     * Blade itself.
     *
     * @return array{rows: list<array<string, mixed>>, dayTotalMinutes: array<string, int>, grandTotalMinutes: int}
     */
    private function buildReadOnlyGrid(Schedule $schedule, ScheduleWeek $week): array
    {
        $dayKeys = collect($week->days())->map(fn ($date): string => $date->toDateString())->all();

        $byUser = $schedule->shifts->groupBy('user_id');

        $rows = $byUser->map(function ($shifts) use ($dayKeys): array {
            /** @var Collection<int, ScheduleShift> $shifts */
            $user = $shifts->first()->user;
            $byDate = $shifts->groupBy(fn (ScheduleShift $shift): string => $shift->shift_date->toDateString());

            return [
                'user_id' => $user->id,
                'name' => $user->name,
                'inactive' => $user->trashed() || ! $user->is_active,
                'shiftsByDate' => collect($dayKeys)->mapWithKeys(fn (string $date): array => [$date => $byDate->get($date, collect())->all()])->all(),
                'totalMinutes' => $shifts->sum(fn (ScheduleShift $shift): int => $shift->durationMinutes()),
            ];
        })->sortBy('name')->values()->all();

        $dayTotalMinutes = collect($dayKeys)->mapWithKeys(function (string $date) use ($schedule): array {
            $minutes = $schedule->shifts
                ->filter(fn (ScheduleShift $shift): bool => $shift->shift_date->toDateString() === $date)
                ->sum(fn (ScheduleShift $shift): int => $shift->durationMinutes());

            return [$date => $minutes];
        })->all();

        return [
            'rows' => $rows,
            'dayTotalMinutes' => $dayTotalMinutes,
            'grandTotalMinutes' => array_sum($dayTotalMinutes),
        ];
    }

    public function edit(Schedule $schedule): View
    {
        $this->authorize('update', $schedule);

        $schedule->load('shifts');
        $week = ScheduleWeek::for($schedule->week_start_date);

        $priorWeeks = Schedule::query()
            ->where('week_start_date', '<', $week->startDate->toDateString())
            ->withCount('shifts')
            ->orderByDesc('week_start_date')
            ->limit(10)
            ->get()
            ->map(fn (Schedule $prior): array => [
                'id' => $prior->id,
                'label' => ScheduleWeek::for($prior->week_start_date)->label(),
                'shifts_count' => $prior->shifts_count,
            ])
            ->values()
            ->all();

        return view('employee::schedules.edit', [
            'schedule' => $schedule,
            'week' => $week,
            'days' => $week->daysWithLabels(),
            'priorWeeks' => $priorWeeks,
            ...$this->buildEditableGrid($schedule, $week),
        ]);
    }

    /**
     * Every active employee is a row, always — not just whoever already
     * has a shift, and with no separate "add employee" step to get one
     * onto the schedule at all. An employee who has a shift here but is
     * no longer active is still included (an existing shift's employee
     * is never silently dropped from view), badged inactive the same
     * way the read-only show page does.
     *
     * At most one shift per (employee, day): a cell's two fields are a
     * single Start/End pair, not a repeater — "leave blank for days
     * off." If the DB genuinely holds more than one for a cell (a
     * split shift saved by an earlier version of this editor, or
     * copied in from a week that had one), the earliest-starting one
     * is what's shown and re-saving this form replaces the cell with
     * only that.
     *
     * Each cell is keyed "{user_id}_{shift_date}", not a bare
     * incrementing index — UpdateScheduleRequest's own docblock
     * explains why: the key has to be derivable the same way on both a
     * fresh render and an old-input-repopulated one after a validation
     * failure, and a content-derived key needs no position bookkeeping
     * to do that. starts_at/ends_at old-input precedence itself is
     * handled by <x-form.time-field> internally (old($name, $value),
     * the same as every other x-form.* field) — old() is read here too,
     * purely so the per-row/per-day/grand totals reflect a failed
     * submission's own values rather than the stale persisted ones.
     *
     * @return array{rows: list<array<string, mixed>>, dayTotalMinutes: array<string, int>, grandTotalMinutes: int}
     */
    private function buildEditableGrid(Schedule $schedule, ScheduleWeek $week): array
    {
        $dayKeys = collect($week->days())->map(fn ($date): string => $date->toDateString())->all();

        $activeIds = $this->employees->active()->pluck('id')->all();
        $scheduledIds = $schedule->shifts->pluck('user_id')->unique()->all();
        $allIds = collect($activeIds)->merge($scheduledIds)->unique()->values()->all();
        /** @var array<int, string> $namesById */
        $namesById = $this->employees->findMany($allIds)->pluck('name', 'id')->all();

        // A plain array, not a keyed Collection — Collection::get() on a
        // string-keyed Collection has previously triggered a PHPStan
        // nullsafe.neverNull false positive on the missing-key branch
        // (see ActiveEmployeeReader::findMany()'s own history); a plain
        // array with ?? doesn't go through that generic-typed method at
        // all, sidestepping it the same way.
        /** @var array<string, ScheduleShift> $existingByCell */
        $existingByCell = $schedule->shifts
            ->groupBy(fn (ScheduleShift $shift): string => $shift->user_id.'_'.$shift->shift_date->toDateString())
            ->map(fn ($shifts) => $shifts->sortBy('starts_at')->first())
            ->all();

        $dayTotalMinutes = array_fill_keys($dayKeys, 0);
        $grandTotalMinutes = 0;

        $rows = collect($allIds)
            ->sortBy(fn (int $userId): string => $namesById[$userId] ?? '')
            ->map(function (int $userId) use ($dayKeys, $activeIds, $namesById, $existingByCell, &$dayTotalMinutes, &$grandTotalMinutes): array {
                $cells = [];
                $rowTotal = 0;

                foreach ($dayKeys as $date) {
                    $cellKey = "{$userId}_{$date}";
                    $existing = $existingByCell[$cellKey] ?? null;
                    $existingId = $existing !== null ? $existing->id : null;

                    // AppDate::time(), not the raw 'H:i:s' column value
                    // — x-time-field's own presets/lenient parsing are
                    // all in "9:00am" terms, so the field pre-fills in
                    // that same shape rather than the DB's canonical
                    // one. This is only the *fallback* default:
                    // <x-form.time-field> applies old($name, $value)
                    // internally, exactly like every other x-form.*
                    // field, so a validation-failure redirect redisplays
                    // whatever was actually typed without any of this.
                    $displayStartsAt = $existing !== null ? AppDate::time($existing->starts_at) : '';
                    $displayEndsAt = $existing !== null ? AppDate::time($existing->ends_at) : '';

                    // For the totals only — old() is read again here,
                    // independently of the field itself, and run
                    // through ScheduleTime::normalize() before any
                    // duration math: whatever a user just typed (or the
                    // display value above) is lenient-shaped ("9:00am"),
                    // not the bare 'H:i'/'H:i:s' ScheduleShift::
                    // durationMinutes() expects.
                    $startsAtInput = (string) old("shifts.{$cellKey}.starts_at", $displayStartsAt);
                    $endsAtInput = (string) old("shifts.{$cellKey}.ends_at", $displayEndsAt);
                    $normalizedStarts = ScheduleTime::normalize($startsAtInput);
                    $normalizedEnds = ScheduleTime::normalize($endsAtInput);

                    $minutes = $normalizedStarts !== null && $normalizedEnds !== null
                        ? (new ScheduleShift(['starts_at' => $normalizedStarts, 'ends_at' => $normalizedEnds]))->durationMinutes()
                        : 0;

                    $cells[$date] = [
                        'key' => $cellKey,
                        'id' => $existingId,
                        'starts_at' => $displayStartsAt,
                        'ends_at' => $displayEndsAt,
                    ];

                    $rowTotal += $minutes;
                    $dayTotalMinutes[$date] += $minutes;
                }

                $grandTotalMinutes += $rowTotal;

                return [
                    'user_id' => $userId,
                    'name' => $namesById[$userId] ?? "#{$userId}",
                    'inactive' => ! in_array($userId, $activeIds, true),
                    'cells' => $cells,
                    'totalMinutes' => $rowTotal,
                ];
            })
            ->values()
            ->all();

        return [
            'rows' => $rows,
            'dayTotalMinutes' => $dayTotalMinutes,
            'grandTotalMinutes' => $grandTotalMinutes,
        ];
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $this->authorize('update', $schedule);

        $shifts = collect($request->validated('shifts', []));

        $result = $this->service->saveShifts($schedule, $shifts, (int) Auth::id());

        if (! $result->isValid()) {
            return back()->withInput()->withErrors(
                collect($result->errors)->map(fn ($issue): string => $issue->message)->all()
            );
        }

        if ($request->filled('notes')) {
            $schedule->update(['notes' => $request->validated('notes')]);
        }

        return redirect()->route('employee.schedules.edit', $schedule)
            ->with('success', 'Schedule saved.')
            ->with('warnings', collect($result->warnings)->map(fn ($issue): string => $issue->message)->all());
    }

    public function destroy(DeleteScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $this->authorize('delete', $schedule);

        $schedule->deleteWithReason((string) $request->validated('reason'));

        return redirect()->route('employee.schedules.index')->with('success', 'Schedule deleted.');
    }

    /**
     * Resolved manually against withTrashed(), not implicit route-model
     * binding — the target is by definition a trashed record, which the
     * default binding query never sees. See .claude/rules/soft-deletes.md.
     */
    public function restore(int $schedule): RedirectResponse
    {
        $model = Schedule::query()->withTrashed()->findOrFail($schedule);

        $this->authorize('restore', $model);

        $model->restore();

        return redirect()->route('employee.schedules.index')->with('success', 'Schedule restored.');
    }

    public function publish(Schedule $schedule): RedirectResponse
    {
        $this->authorize('publish', $schedule);

        try {
            $this->service->publish($schedule, (int) Auth::id());
        } catch (ScheduleValidationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Schedule published.');
    }

    public function unpublish(Schedule $schedule): RedirectResponse
    {
        $this->authorize('unpublish', $schedule);

        $this->service->unpublish($schedule);

        return back()->with('success', 'Schedule unpublished.');
    }

    public function copyFrom(CopyScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $this->authorize('copyFrom', $schedule);

        $source = Schedule::query()->findOrFail($request->validated('source_schedule_id'));

        $result = $this->service->copyFromWeek($source, $schedule, (int) Auth::id());

        $message = "Copied {$result->copiedCount} shift(s).";

        if ($result->skippedUserIds !== []) {
            $message .= ' Skipped '.count($result->skippedUserIds).' shift(s) for no-longer-active employee(s).';
        }

        return redirect()->route('employee.schedules.edit', $schedule)->with('success', $message);
    }
}
