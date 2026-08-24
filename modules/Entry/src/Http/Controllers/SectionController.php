<?php

declare(strict_types=1);

namespace Modules\Entry\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Core\Http\Controllers\Controller;
use Modules\Entry\Contracts\DepartmentRepositoryContract;
use Modules\Entry\Http\Requests\DeleteSectionRequest;
use Modules\Entry\Http\Requests\StoreSectionRequest;
use Modules\Entry\Http\Requests\UpdateSectionRequest;
use Modules\Entry\Models\Section;

/**
 * Full CRUD, admin and above only — every action is a flat
 * manage-sections ability check (Gate, no model argument), the same
 * pattern DailyEntryController/DepartmentOptionsController already use.
 * No SectionPolicy: unlike UserPolicy, there's no record-level nuance
 * here (no actor-vs-subject rule) — a flat role floor is the whole
 * story, so a Policy class would be pure ceremony.
 */
final class SectionController extends Controller
{
    public function __construct(private readonly DepartmentRepositoryContract $departments) {}

    public function index(Request $request): View
    {
        $this->authorize('manage-sections');

        $query = Section::query()->withDeletedIfRequested()->withCount('departments');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('active')) {
            $query->where('is_active', $request->boolean('active'));
        }

        return view('entry::sections.index', [
            'sections' => $query->orderBy('name')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('manage-sections');

        return view('entry::sections.create', [
            'departmentOptions' => $this->departments->options(),
        ]);
    }

    public function store(StoreSectionRequest $request): RedirectResponse
    {
        $this->authorize('manage-sections');

        $section = Section::query()->create([
            ...$request->safe()->except(['department_ids', 'profit_percentage']),
            // profit_percentage is a plain percent string ("12.50",
            // "-5.25") from the form; PercentageCast::set() converts it
            // to the stored basis-points column — same remap pattern as
            // UserService's hourly_wage -> hourly_wage_cents.
            'profit_percentage_basis_points' => $request->validated('profit_percentage'),
        ]);
        $section->syncDepartments($request->validated('department_ids', []));

        return redirect()->route('entry.sections.index')->with('success', 'Section created.');
    }

    public function edit(Section $section): View
    {
        $this->authorize('manage-sections');

        $pivotRows = $section->departmentPivotRows();
        $options = $this->departments->options();

        // Surface an orphaned selection in the multiselect too, rather
        // than an id it silently can't label — so an admin sees it and
        // can consciously remove it. See Section's own docblock.
        foreach ($pivotRows as $row) {
            $options[$row->department_id] ??= Section::formatDepartmentLabel(null, $row->department_id);
        }

        return view('entry::sections.edit', [
            'section' => $section,
            'departmentOptions' => $options,
            'selectedDepartmentIds' => $pivotRows->pluck('department_id')->all(),
        ]);
    }

    public function update(UpdateSectionRequest $request, Section $section): RedirectResponse
    {
        $this->authorize('manage-sections');

        $section->update([
            ...$request->safe()->except(['department_ids', 'profit_percentage']),
            'profit_percentage_basis_points' => $request->validated('profit_percentage'),
        ]);
        $section->syncDepartments($request->validated('department_ids', []));

        return redirect()->route('entry.sections.index')->with('success', 'Section updated.');
    }

    public function destroy(DeleteSectionRequest $request, Section $section): RedirectResponse
    {
        $this->authorize('manage-sections');

        $section->deleteWithReason($request->validated('reason'));

        return redirect()->route('entry.sections.index')->with('success', 'Section deleted.');
    }

    /**
     * Resolved manually against withTrashed(), not implicit route-model
     * binding — the target is by definition a trashed record, which the
     * default binding query (scoped by SoftDeletingScope) never sees.
     * See .claude/rules/soft-deletes.md.
     */
    public function restore(int $section): RedirectResponse
    {
        $this->authorize('manage-sections');

        Section::query()->withTrashed()->findOrFail($section)->restore();

        return redirect()->route('entry.sections.index')->with('success', 'Section restored.');
    }
}
