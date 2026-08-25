<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Core\Http\Controllers\Controller;
use Modules\Core\Services\BusinessDayResolver;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\FuelVolume\DTOs\FuelVolumeDispensedResult;
use Modules\FuelVolume\Enums\FuelGrade;
use Modules\FuelVolume\Http\Requests\DeleteFuelVolumeEntryRequest;
use Modules\FuelVolume\Http\Requests\StoreFuelVolumeEntryRequest;
use Modules\FuelVolume\Http\Requests\UpdateFuelVolumeEntryRequest;
use Modules\FuelVolume\Models\FuelVolumeEntry;
use Modules\FuelVolume\Models\FuelVolumeEntryGrade;
use Modules\FuelVolume\Services\FuelVolumeCalculator;
use Modules\FuelVolume\Services\FuelVolumeEntryService;

/**
 * Thin controller — validation lives in the form requests, writes in
 * FuelVolumeEntryService, record-level rules in FuelVolumeEntryPolicy.
 * The index/create/edit/show views referenced below don't exist yet —
 * Phase 3 builds create/edit, Phase 4 builds index/show/delete. This
 * controller, FuelVolumeEntryService, and FuelVolumeCalculator are
 * already fully wired and testable against real data independent of
 * those views, the same staging DailyEntryController's own docblock
 * describes for Daily Data.
 */
final class FuelVolumeEntryController extends Controller
{
    /**
     * Every top-level fuel_volume_entries field a create or update
     * submits — the shape FuelVolumeEntryService::save() expects for
     * its $attributes parameter.
     *
     * @var array<int, string>
     */
    private const ATTRIBUTE_FIELDS = ['business_date', 'status', 'notes'];

    public function __construct(
        private readonly FuelVolumeEntryService $service,
        private readonly FuelVolumeCalculator $calculator,
    ) {}

    /**
     * Default month is the current business month — same
     * BusinessDayResolver-derived pattern as DailyEntryController::index(),
     * not a bare/ad-hoc "what day is it" call (.claude/rules/datetime.md).
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', FuelVolumeEntry::class);

        $monthParam = $request->string('month')->toString();
        $anchor = $monthParam !== ''
            ? CarbonImmutable::createFromFormat('Y-m-d', "{$monthParam}-01")
            : app(BusinessDayResolver::class)->today()->date;
        $monthStart = $anchor->startOfMonth();
        $monthEnd = $anchor->endOfMonth();
        $monthValue = substr($monthStart->toDateString(), 0, 7);

        $status = $request->string('status')->toString();

        $entries = FuelVolumeEntry::query()
            ->withDeletedIfRequested()
            ->whereBetween('business_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->with('grades')
            ->orderByDesc('business_date')
            ->paginate(15)
            ->withQueryString();

        return view('fuel-volume::entries.index', [
            'entries' => $entries,
            'monthValue' => $monthValue,
            'monthTotalsByGrade' => $this->monthTotalsByGrade($monthStart, $monthEnd),
        ]);
    }

    public function show(FuelVolumeEntry $fuelVolumeEntry): View
    {
        $this->authorize('view', $fuelVolumeEntry);

        $fuelVolumeEntry->load(['grades', 'deliveries']);

        return view('fuel-volume::entries.show', [
            'fuelVolumeEntry' => $fuelVolumeEntry,
            'dispensed' => $this->dispensedByGrade($fuelVolumeEntry),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', FuelVolumeEntry::class);

        return view('fuel-volume::entries.create', [
            'previousByGrade' => $this->previousByGrade(app(BusinessDayResolver::class)->today()->date),
        ]);
    }

    public function store(StoreFuelVolumeEntryRequest $request): RedirectResponse
    {
        $this->authorize('create', FuelVolumeEntry::class);

        $fuelVolumeEntry = $this->service->save(
            fuelVolumeEntry: null,
            attributes: $request->safe()->only(self::ATTRIBUTE_FIELDS),
            grades: $request->validated('grades', []),
            deliveries: $request->validated('deliveries', []),
        );

        return redirect()
            ->route('fuel-volume.entries.edit', $fuelVolumeEntry)
            ->with('success', 'Fuel volume entry saved.');
    }

    /**
     * Authorized against 'view', not 'update' — a locked-out staff
     * member (past the lock window, or the entry's already Complete)
     * still needs to SEE this page, read-only with an explanatory
     * banner, rather than a 403. The actual submit
     * (update(), below) still enforces the real 'update' policy, so a
     * crafted POST from a locked-out user is rejected regardless of
     * what this action rendered.
     */
    public function edit(FuelVolumeEntry $fuelVolumeEntry): View
    {
        $this->authorize('view', $fuelVolumeEntry);

        $fuelVolumeEntry->load(['grades', 'deliveries']);

        return view('fuel-volume::entries.edit', [
            'fuelVolumeEntry' => $fuelVolumeEntry,
            'dispensed' => $this->dispensedByGrade($fuelVolumeEntry),
            'readOnly' => request()->user()?->cannot('update', $fuelVolumeEntry) ?? true,
        ]);
    }

    public function update(UpdateFuelVolumeEntryRequest $request, FuelVolumeEntry $fuelVolumeEntry): RedirectResponse
    {
        $this->authorize('update', $fuelVolumeEntry);

        $this->service->save(
            fuelVolumeEntry: $fuelVolumeEntry,
            attributes: $request->safe()->only(self::ATTRIBUTE_FIELDS),
            grades: $request->validated('grades', []),
            deliveries: $request->validated('deliveries', []),
        );

        return redirect()
            ->route('fuel-volume.entries.edit', $fuelVolumeEntry)
            ->with('success', 'Fuel volume entry saved.');
    }

    public function destroy(DeleteFuelVolumeEntryRequest $request, FuelVolumeEntry $fuelVolumeEntry): RedirectResponse
    {
        $this->authorize('delete', $fuelVolumeEntry);

        $this->service->delete($fuelVolumeEntry, $request->validated('reason'));

        return redirect()->route('fuel-volume.entries.index')->with('success', 'Fuel volume entry deleted.');
    }

    /**
     * Resolved manually against withTrashed(), not implicit route-model
     * binding — the target is by definition a trashed record, which the
     * default binding query never sees. See .claude/rules/soft-deletes.md.
     */
    public function restore(int $fuelVolumeEntry): RedirectResponse
    {
        $entry = FuelVolumeEntry::query()->withTrashed()->findOrFail($fuelVolumeEntry);

        $this->authorize('restore', $entry);

        $entry->restore();

        return redirect()->route('fuel-volume.entries.index')->with('success', 'Fuel volume entry restored.');
    }

    /**
     * @return array<string, FuelVolumeDispensedResult>
     */
    private function dispensedByGrade(FuelVolumeEntry $fuelVolumeEntry): array
    {
        $dispensed = [];

        foreach (FuelGrade::cases() as $grade) {
            $dispensed[$grade->value] = $this->calculator->forGrade($fuelVolumeEntry, $grade);
        }

        return $dispensed;
    }

    /**
     * Total dispensed per grade across every entry in the month —
     * never soft-deleted rows regardless of ?with_deleted=1 (an
     * aggregate never consults that flag, see
     * .claude/rules/soft-deletes.md), and independent of the paginated
     * table below it (15 rows/page) since the header strip always
     * summarizes the whole month. Each entry's own dispensed figure
     * already looks back through any gap correctly on its own (see
     * FuelVolumeCalculator::forGrade()), so summing per-entry dispensed
     * telescopes to the same total a from-scratch first-to-last
     * calculation would give — a first-ever entry for a grade (no
     * previous reading at all) contributes nothing, not an error.
     *
     * @return array<string, FuelVolume>
     */
    private function monthTotalsByGrade(CarbonImmutable $monthStart, CarbonImmutable $monthEnd): array
    {
        $monthEntries = FuelVolumeEntry::query()
            ->whereBetween('business_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get();

        $totals = [];

        foreach (FuelGrade::cases() as $grade) {
            $totals[$grade->value] = $monthEntries->reduce(
                function (FuelVolume $carry, FuelVolumeEntry $entry) use ($grade): FuelVolume {
                    $result = $this->calculator->forGrade($entry, $grade);

                    return $result->hasPrevious() ? $carry->add($result->dispensed) : $carry;
                },
                FuelVolume::zero(),
            );
        }

        return $totals;
    }

    /**
     * The create form's per-grade "previous reading" helper text — see
     * FuelVolumeCalculator::previousGradeRow()'s own docblock for why
     * this is a narrower lookup than dispensedByGrade() above.
     *
     * @return array<string, FuelVolumeEntryGrade|null>
     */
    private function previousByGrade(CarbonImmutable $businessDate): array
    {
        $previous = [];

        foreach (FuelGrade::cases() as $grade) {
            $previous[$grade->value] = $this->calculator->previousGradeRow($businessDate, $grade);
        }

        return $previous;
    }
}
