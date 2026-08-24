<?php

declare(strict_types=1);

namespace Modules\Entry\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\BusinessDayResolver;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Contracts\DepartmentRepositoryContract;
use Modules\Entry\Models\DailyEntry;
use Modules\Entry\Models\DailyEntryCardTransaction;
use Modules\Entry\Models\DailyEntryCategorySale;
use Modules\Entry\Models\DailyEntryFuelSale;
use Modules\Entry\Models\DailyEntrySectionTotal;
use Modules\Entry\Models\DailyEntryShift;
use Modules\Entry\Models\Department;
use Modules\Entry\Models\Section;

/**
 * A month of DailyEntry data for local development — one soft-deleted,
 * one draft, one deliberately unbalanced, so every screen (index
 * filters, the deleted-records banner, the Phase 2 reconciliation
 * panel) has something real to show. Idempotent on business_date: a
 * date that already has an active entry is skipped, so re-running
 * `php artisan db:seed` doesn't duplicate a month's data or trip the
 * (store_id, business_date) uniqueness constraint.
 *
 * Reads real pb_departments/sections/section_department data already
 * present locally rather than inventing any — category sales and
 * section totals are only as good as whatever's actually
 * imported/configured (see docs/external-tables.md). A department with
 * no section assignment simply lands in the Unassigned bucket (no
 * daily_entry_section_totals row for it), never an error.
 */
final class EntryDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('email', 'owner@hellodeer.test')->first()
            ?? User::query()->first();

        if ($owner === null) {
            $this->command->warn('EntryDatabaseSeeder: no user found to attribute daily entries to — skipping.');

            return;
        }

        $departments = app(DepartmentRepositoryContract::class)->all()->take(8);

        if ($departments->isEmpty()) {
            $this->command->warn('EntryDatabaseSeeder: pb_departments has no rows — skipping category/section sales. See docs/external-tables.md.');
        }

        // Anchor once, then pure date arithmetic on the result — a second
        // ->today() call per iteration is what .claude/rules/datetime.md
        // actually bans, not subDays() on an already-resolved date.
        $anchor = app(BusinessDayResolver::class)->today()->date;

        $created = 0;

        for ($daysAgo = 30; $daysAgo >= 1; $daysAgo--) {
            $businessDate = $anchor->subDays($daysAgo);

            // withTrashed() — this dedup check must also see the one
            // deliberately soft-deleted seeded entry (daysAgo === 20
            // below), or every re-run would create and re-trash a fresh
            // duplicate for that date instead of leaving the original
            // alone.
            if (DailyEntry::query()->withTrashed()->where('business_date', $businessDate->toDateString())->exists()) {
                continue;
            }

            $factory = DailyEntry::factory();

            $factory = match ($daysAgo) {
                10 => $factory->draft(),
                5 => $factory->unbalanced(),
                default => $factory,
            };

            $dailyEntry = $factory->create([
                'business_date' => $businessDate,
                'created_by' => $owner->id,
            ]);

            $this->seedShifts($dailyEntry);
            $this->seedCardTransactions($dailyEntry);
            $this->seedFuelSales($dailyEntry);
            $this->seedCategoryAndSectionSales($dailyEntry, $departments);

            if ($daysAgo === 20) {
                $dailyEntry->deleteWithReason('Seeded example — demonstrates the deleted-records view.');
            }

            $created++;
        }

        $this->command->info("EntryDatabaseSeeder: seeded {$created} daily entries (skipped dates that already had one).");
    }

    private function seedShifts(DailyEntry $dailyEntry): void
    {
        $shiftCount = fake()->numberBetween(3, 4);

        for ($i = 1; $i <= $shiftCount; $i++) {
            DailyEntryShift::factory()->for($dailyEntry)->create(['sort_order' => $i]);
        }
    }

    private function seedCardTransactions(DailyEntry $dailyEntry): void
    {
        DailyEntryCardTransaction::factory()->for($dailyEntry)->create();
        DailyEntryCardTransaction::factory()->afd()->for($dailyEntry)->create();
    }

    private function seedFuelSales(DailyEntry $dailyEntry): void
    {
        DailyEntryFuelSale::factory()->for($dailyEntry)->create();
        DailyEntryFuelSale::factory()->midgrade()->for($dailyEntry)->create();
        DailyEntryFuelSale::factory()->premium()->for($dailyEntry)->create();
        DailyEntryFuelSale::factory()->diesel()->for($dailyEntry)->create();
    }

    /**
     * @param  Collection<int, Department>  $departments
     */
    private function seedCategoryAndSectionSales(DailyEntry $dailyEntry, Collection $departments): void
    {
        if ($departments->isEmpty()) {
            return;
        }

        $sectionNamesById = [];

        foreach ($departments as $department) {
            $rawSectionId = DB::table('section_department')
                ->where('department_id', $department->department_number)
                ->value('section_id');
            $sectionId = $rawSectionId === null ? null : (int) $rawSectionId;

            $sectionName = null;

            if ($sectionId !== null) {
                // withTrashed() — this is a point-in-time snapshot read,
                // not a live-membership check, so a section trashed since
                // the pivot was created (e.g. a leftover from a test run)
                // still contributes its name, same as
                // DailyEntryShift::dailyEntry()'s own display-relation fix.
                $sectionName = $sectionNamesById[$sectionId]
                    ??= Section::query()->withTrashed()->find($sectionId)?->name;
            }

            DailyEntryCategorySale::factory()->for($dailyEntry)->create([
                'department_id' => $department->department_number,
                'department_name_snapshot' => $department->description,
                'department_number_snapshot' => $department->department_number,
                'section_id_snapshot' => $sectionId,
                'section_name_snapshot' => $sectionName,
            ]);
        }

        $bySection = $dailyEntry->categorySales()
            ->whereNotNull('section_id_snapshot')
            ->get()
            ->groupBy('section_id_snapshot');

        foreach ($bySection as $sectionId => $rows) {
            /** @var Collection<int, DailyEntryCategorySale> $rows */
            DailyEntrySectionTotal::factory()->for($dailyEntry)->create([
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
