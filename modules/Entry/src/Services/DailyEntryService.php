<?php

declare(strict_types=1);

namespace Modules\Entry\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\Service;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Contracts\DepartmentRepositoryContract;
use Modules\Entry\Enums\FuelGrade;
use Modules\Entry\Enums\Terminal;
use Modules\Entry\Models\DailyEntry;
use Modules\Entry\Models\DailyEntryCardTransaction;
use Modules\Entry\Models\DailyEntryCategorySale;
use Modules\Entry\Models\DailyEntryFuelSale;
use Modules\Entry\Models\DailyEntrySectionTotal;
use Modules\Entry\Models\DailyEntryShift;
use Modules\Entry\Models\Section;

/**
 * One transaction, one save. StampCorrelationId middleware has already
 * stamped one correlation_id for the whole request before this ever
 * runs (see .claude/rules/soft-deletes.md's "Cascades" section) — every
 * row this method touches shares it automatically, no extra machinery
 * needed to satisfy "one audit correlation ID per save."
 */
final class DailyEntryService extends Service
{
    public function __construct(private readonly DepartmentRepositoryContract $departments) {}

    /**
     * @param  array<string, mixed>  $attributes  validated top-level daily_entries fields
     * @param  array<int, string>  $shiftNumbers  in display order
     * @param  array<string, array<string, mixed>>  $cardTransactions  keyed by Terminal::value
     * @param  array<int, array<string, mixed>>  $categorySales  each row: department_id, sales_cents, gst_cents, item_count
     * @param  array<string, array<string, mixed>>  $fuelSales  keyed by FuelGrade::value, each: volume_thousandths, sale_cents. Defaults to
     *                                                          empty (not every caller — existing tests, chiefly — has fuel data to pass)
     *                                                          rather than being a required param every call site must widen for.
     */
    public function save(
        ?DailyEntry $dailyEntry,
        array $attributes,
        array $shiftNumbers,
        array $cardTransactions,
        array $categorySales,
        array $fuelSales = [],
    ): DailyEntry {
        return DB::transaction(function () use ($dailyEntry, $attributes, $shiftNumbers, $cardTransactions, $categorySales, $fuelSales): DailyEntry {
            $actorId = Auth::id();

            if ($dailyEntry === null) {
                $dailyEntry = DailyEntry::query()->create([
                    ...$attributes,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);
            } else {
                $dailyEntry->update([...$attributes, 'updated_by' => $actorId]);
            }

            $this->replaceShifts($dailyEntry, $shiftNumbers);
            $this->upsertCardTransactions($dailyEntry, $cardTransactions);
            $this->upsertFuelSales($dailyEntry, $fuelSales);
            $this->upsertCategorySales($dailyEntry, $categorySales);
            $this->rewriteSectionTotals($dailyEntry);

            // Last, and separately: the reconciler needs the category
            // rows just written above, so the variance it reports can
            // only be computed after them — one extra small write in
            // the same transaction, still one correlation_id.
            $dailyEntry->forceFill([
                'variance_cents' => app(DailyEntryReconciler::class)->aggregateVarianceCents($dailyEntry),
            ])->save();

            return $dailyEntry->refresh();
        });
    }

    /**
     * Soft-deletes the whole tree under one correlation ID —
     * DailyEntry::$cascadeDeletes + Modules\Core\Support\
     * SoftDeleteCascade already do this; nothing extra to orchestrate
     * here.
     */
    public function delete(DailyEntry $dailyEntry, string $reason): void
    {
        $dailyEntry->deleteWithReason($reason);
    }

    /**
     * @param  array<int, string>  $shiftNumbers
     */
    private function replaceShifts(DailyEntry $dailyEntry, array $shiftNumbers): void
    {
        $existingByNumber = $dailyEntry->shifts()->get()->keyBy('shift_number');
        $kept = [];

        foreach (array_values($shiftNumbers) as $index => $shiftNumber) {
            $shift = $existingByNumber->get($shiftNumber) ?? new DailyEntryShift;
            $shift->daily_entry_id = $dailyEntry->id;
            $shift->shift_number = $shiftNumber;
            $shift->sort_order = $index + 1;
            $shift->save();

            $kept[] = $shiftNumber;
        }

        $dailyEntry->shifts()
            ->whereNotIn('shift_number', $kept)
            ->get()
            ->each(fn (DailyEntryShift $shift): ?bool => $shift->deleteWithReason('Removed from daily entry on save.'));
    }

    /**
     * @param  array<string, array<string, mixed>>  $cardTransactions
     */
    private function upsertCardTransactions(DailyEntry $dailyEntry, array $cardTransactions): void
    {
        foreach (Terminal::cases() as $terminal) {
            $values = $cardTransactions[$terminal->value] ?? [];

            DailyEntryCardTransaction::query()->updateOrCreate(
                ['daily_entry_id' => $dailyEntry->id, 'terminal' => $terminal->value],
                [
                    'visa_cents' => $values['visa_cents'] ?? 0,
                    'mastercard_cents' => $values['mastercard_cents'] ?? 0,
                    'amex_cents' => $values['amex_cents'] ?? 0,
                    'commercial_cents' => $values['commercial_cents'] ?? 0,
                    'up_credit_cents' => $values['up_credit_cents'] ?? 0,
                    'discover_cents' => $values['discover_cents'] ?? 0,
                    'interac_debit_cents' => $values['interac_debit_cents'] ?? 0,
                    'debit_transaction_count' => $values['debit_transaction_count'] ?? 0,
                    'credit_transaction_count' => $values['credit_transaction_count'] ?? 0,
                ],
            );
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $fuelSales
     */
    private function upsertFuelSales(DailyEntry $dailyEntry, array $fuelSales): void
    {
        foreach (FuelGrade::cases() as $grade) {
            $values = $fuelSales[$grade->value] ?? [];

            DailyEntryFuelSale::query()->updateOrCreate(
                ['daily_entry_id' => $dailyEntry->id, 'grade' => $grade->value],
                [
                    'volume_thousandths' => $values['volume_thousandths'] ?? 0,
                    'sale_cents' => $values['sale_cents'] ?? 0,
                ],
            );
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $categorySales
     */
    private function upsertCategorySales(DailyEntry $dailyEntry, array $categorySales): void
    {
        $kept = [];

        foreach ($categorySales as $row) {
            $departmentId = (string) $row['department_id'];
            $department = $this->departments->find($departmentId);

            [$sectionId, $sectionName] = $this->resolveSection($departmentId);

            DailyEntryCategorySale::query()->updateOrCreate(
                ['daily_entry_id' => $dailyEntry->id, 'department_id' => $departmentId],
                [
                    // Not $department?->description ?? '...' — PHPStan's
                    // nullsafe.neverNull rule mis-flags that exact
                    // ?-> + ?? combination as unnecessary even though
                    // $department is genuinely nullable here (confirmed
                    // with an isolated repro outside this codebase); this
                    // ternary is behaviourally identical and sidesteps
                    // the false positive.
                    'department_name_snapshot' => $department !== null ? $department->description : "Unknown category (#{$departmentId})",
                    'department_number_snapshot' => $departmentId,
                    'section_id_snapshot' => $sectionId,
                    'section_name_snapshot' => $sectionName,
                    'sales_cents' => $row['sales_cents'] ?? 0,
                    'gst_cents' => $row['gst_cents'] ?? 0,
                    'item_count' => $row['item_count'] ?? 0,
                ],
            );

            $kept[] = $departmentId;
        }

        $dailyEntry->categorySales()
            ->whereNotIn('department_id', $kept)
            ->get()
            ->each(fn (DailyEntryCategorySale $row): ?bool => $row->deleteWithReason('Removed from daily entry on save.'));
    }

    /**
     * @return array{0: int|null, 1: string|null}
     */
    private function resolveSection(string $departmentId): array
    {
        $rawSectionId = DB::table('section_department')->where('department_id', $departmentId)->value('section_id');

        if ($rawSectionId === null) {
            return [null, null];
        }

        $sectionId = (int) $rawSectionId;

        // withTrashed() — a point-in-time snapshot read, not a live-
        // membership check, so a section trashed since the pivot was
        // created still contributes its name. See
        // EntryDatabaseSeeder::seedCategoryAndSectionSales() for the
        // same reasoning against the same edge case.
        $sectionName = Section::query()->withTrashed()->find($sectionId)?->name;

        return [$sectionId, $sectionName];
    }

    /**
     * Fully deletes and rewrites every section-total row from the
     * category rows just saved above — "recalculate and rewrite", not a
     * diff-and-patch, per this table's own migration docblock. A
     * category with no section (section_id_snapshot === null)
     * contributes to the synthetic Unassigned bucket, which is never
     * persisted as a row here.
     */
    private function rewriteSectionTotals(DailyEntry $dailyEntry): void
    {
        $dailyEntry->sectionTotals()
            ->get()
            ->each(fn (DailyEntrySectionTotal $row): ?bool => $row->deleteWithReason('Recalculated on daily entry save.'));

        $bySection = $dailyEntry->categorySales()
            ->whereNotNull('section_id_snapshot')
            ->get()
            ->groupBy('section_id_snapshot');

        foreach ($bySection as $sectionId => $rows) {
            $dailyEntry->sectionTotals()->create([
                'section_id' => $sectionId,
                'section_name_snapshot' => $rows->first()->section_name_snapshot,
                'sales_cents' => $rows->reduce(
                    fn (Money $carry, DailyEntryCategorySale $row): Money => $carry->add($row->sales_cents),
                    Money::zero(),
                ),
                'gst_cents' => $rows->reduce(
                    fn (Money $carry, DailyEntryCategorySale $row): Money => $carry->add($row->gst_cents),
                    Money::zero(),
                ),
            ]);
        }
    }
}
