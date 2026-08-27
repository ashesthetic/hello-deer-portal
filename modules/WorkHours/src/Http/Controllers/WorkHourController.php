<?php

declare(strict_types=1);

namespace Modules\WorkHours\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Core\Http\Controllers\Controller;
use Modules\Core\Support\AppDate;
use Modules\Users\Contracts\ActiveEmployeeReader;
use Modules\WorkHours\Http\Requests\DeleteWorkHourRequest;
use Modules\WorkHours\Http\Requests\StoreWorkHourRequest;
use Modules\WorkHours\Http\Requests\UpdateWorkHourRequest;
use Modules\WorkHours\Models\WorkHour;
use Modules\WorkHours\Services\WorkHoursService;

/**
 * Thin controller — validation lives in the form requests, writes in
 * WorkHoursService, record-level rules in WorkHourPolicy. Same shape as
 * FuelVolumeEntryController. The index/create/edit/show views
 * referenced below don't exist yet — Phase 4 builds them; store/update/
 * destroy/restore need no view at all and are already fully wired and
 * testable against real data.
 */
final class WorkHourController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const ATTRIBUTE_FIELDS = ['user_id', 'work_date', 'worked_minutes', 'notes'];

    public function __construct(
        private readonly WorkHoursService $service,
        private readonly ActiveEmployeeReader $employees,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', WorkHour::class);

        $workHours = WorkHour::query()
            ->withDeletedIfRequested()
            ->with('user')
            ->when($request->filled('user_id'), fn ($query) => $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('from'), fn ($query) => $query->where('work_date', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn ($query) => $query->where('work_date', '<=', $request->string('to')->toString()))
            ->orderByDesc('work_date')
            ->paginate(20)
            ->withQueryString();

        return view('work-hours::index', [
            'workHours' => $workHours,
            'employees' => $this->employees->active(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', WorkHour::class);

        return view('work-hours::create', [
            'employees' => $this->employees->active(),
            'today' => AppDate::today()->toDateString(),
        ]);
    }

    public function store(StoreWorkHourRequest $request): RedirectResponse
    {
        $this->authorize('create', WorkHour::class);

        $workHour = $this->service->create($request->safe()->only(self::ATTRIBUTE_FIELDS));

        return redirect()->route('work-hours.show', $workHour)->with('success', 'Work hours saved.');
    }

    public function show(WorkHour $workHour): View
    {
        $this->authorize('view', $workHour);

        return view('work-hours::show', ['workHour' => $workHour]);
    }

    /**
     * Authorized against 'view', not 'update' — a locked-out manager
     * (past the lock window) still needs to SEE this page read-only
     * with an explanatory banner, rather than a 403 — same reasoning as
     * FuelVolumeEntryController::edit()'s own docblock. The actual
     * submit (update(), below) still enforces the real 'update' policy.
     */
    public function edit(WorkHour $workHour): View
    {
        $this->authorize('view', $workHour);

        return view('work-hours::edit', [
            'workHour' => $workHour,
            'employees' => $this->employees->active(),
            'readOnly' => request()->user()?->cannot('update', $workHour) ?? true,
        ]);
    }

    public function update(UpdateWorkHourRequest $request, WorkHour $workHour): RedirectResponse
    {
        $this->authorize('update', $workHour);

        $this->service->update($workHour, $request->safe()->only(self::ATTRIBUTE_FIELDS));

        return redirect()->route('work-hours.show', $workHour)->with('success', 'Work hours saved.');
    }

    public function destroy(DeleteWorkHourRequest $request, WorkHour $workHour): RedirectResponse
    {
        $this->authorize('delete', $workHour);

        $this->service->delete($workHour, $request->validated('reason'));

        return redirect()->route('work-hours.index')->with('success', 'Work hours entry deleted.');
    }

    /**
     * Resolved manually against withTrashed(), not implicit route-model
     * binding — the target is by definition a trashed record, which the
     * default binding query never sees. See .claude/rules/soft-deletes.md.
     */
    public function restore(int $workHour): RedirectResponse
    {
        $entry = WorkHour::query()->withTrashed()->findOrFail($workHour);

        $this->authorize('restore', $entry);

        $entry->restore();

        return redirect()->route('work-hours.index')->with('success', 'Work hours entry restored.');
    }
}
