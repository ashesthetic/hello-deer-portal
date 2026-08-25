<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Services;

use Carbon\CarbonImmutable;
use Modules\Core\Services\Service;
use Modules\FuelVolume\DTOs\FuelVolumeDispensedResult;
use Modules\FuelVolume\Enums\FuelGrade;
use Modules\FuelVolume\Enums\FuelVolumeEntryStatus;
use Modules\FuelVolume\Models\FuelVolumeEntry;
use Modules\FuelVolume\Models\FuelVolumeEntryGrade;

/**
 * Display-only — never persisted as truth, never blocks a save. Server-
 * side recalculation on read is authoritative, the same rule
 * .claude/rules/money.md already states for a live client-side reconciler
 * preview: this runs against $fuelVolumeEntry's own saved grade rows, not
 * live form input, so it only has something meaningful to say about an
 * entry that's already been saved at least once (the create form's own
 * live preview is a client-side duplicate of this same formula, same
 * reasoning as Daily Data's reconciliation panel).
 */
final class FuelVolumeCalculator extends Service
{
    public function forGrade(FuelVolumeEntry $fuelVolumeEntry, FuelGrade $grade): FuelVolumeDispensedResult
    {
        $previousEntry = $this->previousCompleteEntry($fuelVolumeEntry);

        if ($previousEntry === null) {
            return FuelVolumeDispensedResult::none();
        }

        $previousGrade = $previousEntry->gradeRow($grade);
        $currentGrade = $fuelVolumeEntry->gradeRow($grade);

        if ($previousGrade === null || $currentGrade === null) {
            return FuelVolumeDispensedResult::none();
        }

        $dispensed = $previousGrade->tc_volume_ml->add($currentGrade->added_volume_ml)->subtract($currentGrade->tc_volume_ml);
        $gapDays = (int) $previousEntry->business_date->diffInDays($fuelVolumeEntry->business_date);

        $warning = match (true) {
            // FuelVolume has no isNegative() of its own (nothing else in
            // Core ever needs a fuel volume to go negative) — this is
            // the one place a "volume" is deliberately allowed to be
            // negative, since it's the very signal that flags a
            // mistyped reading, so the raw thousandths() int is checked
            // directly rather than adding a method the rest of the app
            // would never otherwise call.
            $dispensed->thousandths() < 0 => 'TC volume rose more than the added fuel accounts for — check for a mistyped reading.',
            $gapDays > 1 => "No entry found for {$gapDays} days before this one — dispensed reflects the full gap, not a single day.",
            default => null,
        };

        return FuelVolumeDispensedResult::make(
            previousVolume: $previousGrade->tc_volume_ml,
            previousDate: $previousEntry->business_date,
            dispensed: $dispensed,
            gapDays: $gapDays,
            warning: $warning,
        );
    }

    /**
     * The most recent Complete entry's grade row before a given business
     * date — the narrower lookup the create form uses (no
     * FuelVolumeEntry exists yet to run forGrade() against): just enough
     * to show "previous reading" as inline helper text on each grade's
     * TC Volume field while the cashier types, per Phase 3's own
     * behaviour spec. Computed once, against today's business date, at
     * page load — it does not live-update if the date picker is changed
     * to a different day, a deliberate simplification for a helper-text
     * hint rather than an authoritative figure (the server-side
     * recalculation on save/read is what's authoritative either way).
     */
    public function previousGradeRow(CarbonImmutable $businessDate, FuelGrade $grade): ?FuelVolumeEntryGrade
    {
        $previousEntry = FuelVolumeEntry::query()
            ->where('status', FuelVolumeEntryStatus::Complete->value)
            ->where('business_date', '<', $businessDate->toDateString())
            ->orderByDesc('business_date')
            ->first();

        return $previousEntry?->gradeRow($grade);
    }

    /**
     * The most recent Complete entry strictly before this one — a Draft
     * is skipped (an unreconciled reading isn't a trustworthy baseline),
     * and $fuelVolumeEntry itself is excluded so re-running this against
     * an already-saved entry doesn't compare it against itself. No
     * explicit store_id filter: BelongsToStore's own global scope
     * already limits every FuelVolumeEntry query to the current store,
     * the same as every other per-store query in this app.
     */
    private function previousCompleteEntry(FuelVolumeEntry $fuelVolumeEntry): ?FuelVolumeEntry
    {
        return FuelVolumeEntry::query()
            ->where('status', FuelVolumeEntryStatus::Complete->value)
            ->where('business_date', '<', $fuelVolumeEntry->business_date->toDateString())
            ->when($fuelVolumeEntry->exists, fn ($query) => $query->where('id', '!=', $fuelVolumeEntry->id))
            ->orderByDesc('business_date')
            ->first();
    }
}
