<?php

declare(strict_types=1);

namespace Modules\Entry\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Core\Http\Controllers\Controller;
use Modules\Core\Services\BusinessDayResolver;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Contracts\DepartmentRepositoryContract;
use Modules\Entry\Http\Requests\DeleteDailyEntryRequest;
use Modules\Entry\Http\Requests\StoreDailyEntryRequest;
use Modules\Entry\Http\Requests\UpdateDailyEntryRequest;
use Modules\Entry\Models\DailyEntry;
use Modules\Entry\Models\DailyEntryCategorySale;
use Modules\Entry\Models\Department;
use Modules\Entry\Models\Section;
use Modules\Entry\Services\DailyEntryService;

/**
 * Five abilities, still no DailyEntryPolicy — same reasoning as
 * SectionController's own docblock: Admin and above only, end to end
 * (view/manage/delete all resolve to the same Role::Admin floor today —
 * see modules/Entry/config/entry.php), and no lock-after-N-days rule
 * either (Daily Data's own Phase 0 dropped that entirely), so there is
 * no actor-vs-subject or record-age nuance left for a Policy class to
 * hold. The extra pair (view/manage-daily-data-sensitive, super_admin
 * only, gating just the Voids & Key Overrides fields) is still a flat
 * ability floor, not a record-level rule — checked inline via @can in
 * the views and Rule::prohibitedIf in the form request, not a reason on
 * its own to introduce a Policy class here.
 *
 * The index/create/edit views referenced below don't exist yet — Phase
 * 3 builds create/edit, Phase 4 builds index/show. This controller and
 * DailyEntryService are already fully wired and testable against real
 * data independent of those views.
 */
final class DailyEntryController extends Controller
{
    /**
     * Every *_cents/count/date/status field a create or update submits
     * at the top level — the shape DailyEntryService::save() expects
     * for its $attributes parameter. Kept as one list so store()/
     * update() can't drift from each other on which fields they pass.
     *
     * @var array<int, string>
     */
    private const ATTRIBUTE_FIELDS = [
        'business_date', 'status',
        'total_sales_cents', 'fuel_sales_cents', 'item_sales_cents',
        'store_discount_cents', 'penny_rounding_cents',
        'safedrop_count', 'safedrop_total_cents', 'cash_on_hand_cents',
        'fuel_gst_cents', 'item_gst_cents',
        'pos_sale_cents', 'cash_sale_cents', 'loyalty_cents', 'coupon_cents', 'payouts_cents',
        'pos_payout_cents', 'lotto_payout_cents', 'cashback_payout_cents', 'uhaul_payout_cents', 'vendor_payout_cents',
        'total_transactions', 'fuel_transactions', 'store_transactions',
        // super_admin only — see ValidatesDailyEntryFields's own comment
        // on why omission (not a zero) is what protects an existing
        // value when a lower-role actor re-saves the same record.
        'void_transaction_count', 'undo_key_hits', 'clear_key_hits',
        'journey_discount_cents', 'aeroplan_discount_cents',
        'notes',
    ];

    public function __construct(
        private readonly DailyEntryService $service,
        private readonly DepartmentRepositoryContract $departments,
    ) {}

    /**
     * Default month is the current business month, resolved through
     * BusinessDayResolver rather than any bare/ad-hoc "what day is it"
     * call banned outside AppDate (see .claude/rules/datetime.md —
     * this comment avoids writing those exact banned calls verbatim,
     * since check-dates.sh's grep-based check matches them even inside
     * a comment, same lesson as the directive-inside-a-Blade-comment
     * issue from Phase 3). business_date is a plain calendar-day
     * label with no timezone conversion involved (see HasBusinessDate's
     * own docblock), so a month-range filter on it needs none of
     * AppDate's UTC<->Alberta range helpers either; those are for
     * timestamp columns.
     */
    public function index(Request $request): View
    {
        $this->authorize('view-daily-data');

        $monthParam = $request->string('month')->toString();
        $anchor = $monthParam !== ''
            ? CarbonImmutable::createFromFormat('Y-m-d', "{$monthParam}-01")
            : app(BusinessDayResolver::class)->today()->date;
        $monthStart = $anchor->startOfMonth();
        $monthEnd = $anchor->endOfMonth();
        // Y-m for the <input type="month"> filter's value — substr, not
        // ->format(), which check-dates.sh bans outside AppDate.php.
        $monthValue = substr($monthStart->toDateString(), 0, 7);

        $status = $request->string('status')->toString();

        $query = DailyEntry::query()
            ->withDeletedIfRequested()
            ->whereBetween('business_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->when($status !== '', fn ($q) => $q->where('status', $status));

        $entries = (clone $query)->orderByDesc('business_date')->paginate(15)->withQueryString();

        $monthTotals = [
            'count' => (clone $query)->count(),
            'total_sales_cents' => Money::fromCents((int) (clone $query)->sum('total_sales_cents')),
            'total_gst_cents' => Money::fromCents((int) (clone $query)->sum(DB::raw('fuel_gst_cents + item_gst_cents'))),
            'total_transactions' => (int) (clone $query)->sum('total_transactions'),
        ];

        return view('entry::daily-data.index', [
            'entries' => $entries,
            'monthTotals' => $monthTotals,
            'monthValue' => $monthValue,
        ]);
    }

    public function show(DailyEntry $dailyEntry): View
    {
        $this->authorize('view-daily-data');

        $dailyEntry->load(['shifts', 'cardTransactions', 'fuelSales', 'categorySales', 'sectionTotals']);

        return view('entry::daily-data.show', [
            'dailyEntry' => $dailyEntry,
            'snapshotCategorySections' => $this->snapshotCategorySections($dailyEntry),
        ]);
    }

    public function create(): View
    {
        $this->authorize('manage-daily-data');

        return view('entry::daily-data.create', [
            'categorySections' => $this->categorySections(null),
        ]);
    }

    public function store(StoreDailyEntryRequest $request): RedirectResponse
    {
        $this->authorize('manage-daily-data');

        $dailyEntry = $this->service->save(
            dailyEntry: null,
            attributes: $request->safe()->only(self::ATTRIBUTE_FIELDS),
            shiftNumbers: $request->validated('shifts', []),
            cardTransactions: $this->cardTransactionsFrom($request),
            categorySales: $request->validated('category_sales', []),
            fuelSales: $this->fuelSalesFrom($request),
        );

        return redirect()
            ->route('entry.daily-data.edit', $dailyEntry)
            ->with('success', 'Daily entry saved.');
    }

    public function edit(DailyEntry $dailyEntry): View
    {
        $this->authorize('manage-daily-data');

        $dailyEntry->load(['shifts', 'cardTransactions', 'fuelSales', 'categorySales', 'sectionTotals']);

        return view('entry::daily-data.edit', [
            'dailyEntry' => $dailyEntry,
            'categorySections' => $this->categorySections($dailyEntry),
        ]);
    }

    public function update(UpdateDailyEntryRequest $request, DailyEntry $dailyEntry): RedirectResponse
    {
        $this->authorize('manage-daily-data');

        $this->service->save(
            dailyEntry: $dailyEntry,
            attributes: $request->safe()->only(self::ATTRIBUTE_FIELDS),
            shiftNumbers: $request->validated('shifts', []),
            cardTransactions: $this->cardTransactionsFrom($request),
            categorySales: $request->validated('category_sales', []),
            fuelSales: $this->fuelSalesFrom($request),
        );

        return redirect()
            ->route('entry.daily-data.edit', $dailyEntry)
            ->with('success', 'Daily entry saved.');
    }

    public function destroy(DeleteDailyEntryRequest $request, DailyEntry $dailyEntry): RedirectResponse
    {
        $this->authorize('delete-daily-data');

        $this->service->delete($dailyEntry, $request->validated('reason'));

        return redirect()->route('entry.daily-data.index')->with('success', 'Daily entry deleted.');
    }

    /**
     * Resolved manually against withTrashed(), not implicit route-model
     * binding — the target is by definition a trashed record, which the
     * default binding query (scoped by SoftDeletingScope) never sees.
     * See .claude/rules/soft-deletes.md. Restoring the parent restores
     * every cascaded child automatically (SoftDeleteCascade, keyed off
     * the shared correlation_id from the original delete) — nothing
     * extra to call here.
     */
    public function restore(int $dailyEntry): RedirectResponse
    {
        $this->authorize('delete-daily-data');

        DailyEntry::query()->withTrashed()->findOrFail($dailyEntry)->restore();

        return redirect()->route('entry.daily-data.index')->with('success', 'Daily entry restored.');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function cardTransactionsFrom(StoreDailyEntryRequest|UpdateDailyEntryRequest $request): array
    {
        return $request->validated('card_transactions', []);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function fuelSalesFrom(StoreDailyEntryRequest|UpdateDailyEntryRequest $request): array
    {
        return $request->validated('fuel_sales', []);
    }

    /**
     * Every live department, grouped by its current section (via
     * section_department, not any snapshot) — the same live-lookup
     * DailyEntryService::save() itself re-resolves on every save, edit
     * included (see that method's own docblock), so the form and the
     * write path are always looking at the same grouping. A department
     * with no section lands in a null-keyed "Unassigned" group, sorted
     * last. Each row carries its existing sales_cents/gst_cents from
     * $dailyEntry's own category rows, if any — null on create, or on
     * edit for a department this entry has no row for yet.
     *
     * Plain arrays, not nested Collections — Illuminate\Support\
     * Collection's generic TValue isn't covariant, so a chain of
     * ->map() calls building a shaped array around another Collection
     * fights PHPStan for no real benefit here; the view only ever loops
     * over this once.
     *
     * @return array<int, array{section: Section|null, departments: array<int, array{department: Department, sales_cents: Money|null, gst_cents: Money|null, item_count: int|null}>}>
     */
    private function categorySections(?DailyEntry $dailyEntry): array
    {
        $departments = $this->departments->all();
        $existingByDepartment = $dailyEntry?->categorySales()->get()->keyBy('department_id') ?? collect();

        /** @var Collection<string, int> $sectionIdByDepartment */
        $sectionIdByDepartment = DB::table('section_department')->pluck('section_id', 'department_id');

        // withTrashed() — a department can end up grouped under a section
        // that's since been soft-deleted (see EntryDatabaseSeeder's own
        // comment on the same edge case); still a real, nameable group.
        $sections = Section::query()->withTrashed()->orderBy('name')->get()->keyBy('id');

        $grouped = $departments->groupBy(
            fn (Department $department): int|string => $sectionIdByDepartment->get($department->department_number) ?? 'unassigned',
        );

        $unassigned = $grouped->pull('unassigned');

        $groups = $grouped
            ->map(fn (Collection $departmentsInSection, int $sectionId): array => [
                'section' => $sections->get($sectionId),
                'departments' => $this->categoryRows($departmentsInSection, $existingByDepartment),
            ])
            ->sortBy(fn (array $group): string => $group['section'] !== null ? $group['section']->name : '')
            ->values()
            ->all();

        // Unassigned always sorts last, regardless of name collation.
        if ($unassigned !== null) {
            $groups[] = ['section' => null, 'departments' => $this->categoryRows($unassigned, $existingByDepartment)];
        }

        return $groups;
    }

    /**
     * @param  Collection<int, Department>  $departments
     * @param  Collection<string, DailyEntryCategorySale>  $existingByDepartment
     * @return array<int, array{department: Department, sales_cents: Money|null, gst_cents: Money|null, item_count: int|null}>
     */
    private function categoryRows(Collection $departments, Collection $existingByDepartment): array
    {
        return $departments->map(function (Department $department) use ($existingByDepartment): array {
            $existing = $existingByDepartment->get($department->department_number);

            return [
                'department' => $department,
                'sales_cents' => $existing?->sales_cents,
                'gst_cents' => $existing?->gst_cents,
                'item_count' => $existing?->item_count,
            ];
        })->values()->all();
    }

    /**
     * The show page's grouping — by each category row's own FROZEN
     * section_id_snapshot/section_name_snapshot, never live
     * section_department membership (that's categorySections() above,
     * for the create/edit form only). A financial record's history must
     * not silently regroup itself when a department moves to a
     * different section next month — see daily_entry_category_sales'
     * own migration docblock. Unassigned (section_id_snapshot === null)
     * sorts last.
     *
     * @return array<int, array{sectionName: string, rows: array<int, DailyEntryCategorySale>}>
     */
    private function snapshotCategorySections(DailyEntry $dailyEntry): array
    {
        $bySection = $dailyEntry->categorySales()->get()->groupBy(
            fn (DailyEntryCategorySale $row): int|string => $row->section_id_snapshot ?? 'unassigned',
        );

        $unassigned = $bySection->pull('unassigned');

        $groups = $bySection
            ->map(fn (Collection $rows): array => [
                'sectionName' => (string) $rows->first()->section_name_snapshot,
                'rows' => $rows->values()->all(),
            ])
            ->sortBy(fn (array $group): string => $group['sectionName'])
            ->values()
            ->all();

        if ($unassigned !== null) {
            $groups[] = ['sectionName' => 'Unassigned', 'rows' => $unassigned->values()->all()];
        }

        return $groups;
    }
}
