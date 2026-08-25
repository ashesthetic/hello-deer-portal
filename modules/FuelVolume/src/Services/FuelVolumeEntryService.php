<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\Service;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\FuelVolume\Enums\FuelGrade;
use Modules\FuelVolume\Models\FuelVolumeEntry;
use Modules\FuelVolume\Models\FuelVolumeEntryDelivery;
use Modules\FuelVolume\Models\FuelVolumeEntryGrade;

/**
 * One transaction, one save. StampCorrelationId middleware has already
 * stamped one correlation_id for the whole request before this ever
 * runs (see .claude/rules/soft-deletes.md's "Cascades" section) — every
 * row this method touches shares it automatically, no extra machinery
 * needed to satisfy "one audit correlation ID per save." Same shape as
 * Modules\Entry\Services\DailyEntryService::save().
 */
final class FuelVolumeEntryService extends Service
{
    /**
     * @param  array<string, mixed>  $attributes  validated top-level fuel_volume_entries fields (business_date, status, notes)
     * @param  array<string, array<string, mixed>>  $grades  keyed by FuelGrade::value, each: tc_volume_ml, product_height_mm_tenths, price_per_litre_mills
     * @param  array<string, array<int, array<string, mixed>>>  $deliveries  keyed by FuelGrade::value, each a list of: id (existing row, optional), ticket_number, volume_ml
     */
    public function save(
        ?FuelVolumeEntry $fuelVolumeEntry,
        array $attributes,
        array $grades,
        array $deliveries,
    ): FuelVolumeEntry {
        return DB::transaction(function () use ($fuelVolumeEntry, $attributes, $grades, $deliveries): FuelVolumeEntry {
            $actorId = Auth::id();

            if ($fuelVolumeEntry === null) {
                $fuelVolumeEntry = FuelVolumeEntry::query()->create([
                    ...$attributes,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);
            } else {
                $fuelVolumeEntry->update([...$attributes, 'updated_by' => $actorId]);
            }

            $this->upsertGrades($fuelVolumeEntry, $grades);
            $this->replaceDeliveries($fuelVolumeEntry, $deliveries);
            $this->rewriteAddedVolumeRollup($fuelVolumeEntry);

            return $fuelVolumeEntry->refresh();
        });
    }

    /**
     * Soft-deletes the whole tree under one correlation ID —
     * FuelVolumeEntry::$cascadeDeletes + Modules\Core\Support\
     * SoftDeleteCascade already do this; nothing extra to orchestrate
     * here.
     */
    public function delete(FuelVolumeEntry $fuelVolumeEntry, string $reason): void
    {
        $fuelVolumeEntry->deleteWithReason($reason);
    }

    /**
     * All three rows always exist, zeroed if unused — the same
     * always-create-every-case pattern DailyEntryService::
     * upsertCardTransactions()/upsertFuelSales() already use for their
     * own fixed enum-keyed rows.
     *
     * @param  array<string, array<string, mixed>>  $grades
     */
    private function upsertGrades(FuelVolumeEntry $fuelVolumeEntry, array $grades): void
    {
        foreach (FuelGrade::cases() as $grade) {
            $values = $grades[$grade->value] ?? [];

            FuelVolumeEntryGrade::query()->updateOrCreate(
                ['fuel_volume_entry_id' => $fuelVolumeEntry->id, 'grade' => $grade->value],
                [
                    'tc_volume_ml' => $values['tc_volume_ml'] ?? 0,
                    'product_height_mm_tenths' => $values['product_height_mm_tenths'] ?? 0,
                    'price_per_litre_mills' => $values['price_per_litre_mills'] ?? 0,
                ],
            );
        }
    }

    /**
     * A repeater, not a fixed set of rows — unlike grades, a delivery
     * row only exists if the form actually submitted one. Existing rows
     * (identified by id) are updated in place; anything no longer
     * present is soft-deleted, the same "kept vs removed" pattern
     * DailyEntryService::replaceShifts()/upsertCategorySales() already
     * use for their own repeaters.
     *
     * @param  array<string, array<int, array<string, mixed>>>  $deliveries
     */
    private function replaceDeliveries(FuelVolumeEntry $fuelVolumeEntry, array $deliveries): void
    {
        $kept = [];

        foreach (FuelGrade::cases() as $grade) {
            foreach ($deliveries[$grade->value] ?? [] as $row) {
                $id = $row['id'] ?? null;

                // ->where('id', ...)->first(), not ->find($id) — find()'s
                // return type is a union over "a single model" and "a
                // Collection" depending on whether its argument is a
                // scalar or an array, and $id here is mixed (raw request
                // input), so PHPStan can't narrow it to the scalar
                // overload the way this line actually always uses it.
                $delivery = $id !== null
                    ? $fuelVolumeEntry->deliveries()->where('id', (int) $id)->first()
                    : null;
                $delivery ??= new FuelVolumeEntryDelivery(['fuel_volume_entry_id' => $fuelVolumeEntry->id]);

                $delivery->grade = $grade;
                $delivery->ticket_number = $row['ticket_number'];
                $delivery->volume_ml = $row['volume_ml'];
                $delivery->save();

                $kept[] = $delivery->id;
            }
        }

        $fuelVolumeEntry->deliveries()
            ->whereNotIn('id', $kept)
            ->get()
            ->each(fn (FuelVolumeEntryDelivery $delivery): ?bool => $delivery->deleteWithReason('Removed from fuel volume entry on save.'));
    }

    /**
     * added_volume_ml is a materialized rollup, not form-writable (see
     * FuelVolumeEntryGrade's own $fillable docblock) — recalculated and
     * rewritten in full from this grade's current delivery rows every
     * save, the same "recalculate and rewrite, not diff-and-patch"
     * pattern DailyEntryService::rewriteSectionTotals() already uses.
     */
    private function rewriteAddedVolumeRollup(FuelVolumeEntry $fuelVolumeEntry): void
    {
        foreach (FuelGrade::cases() as $grade) {
            $total = $fuelVolumeEntry->deliveriesFor($grade)->get()->reduce(
                fn (FuelVolume $carry, FuelVolumeEntryDelivery $delivery): FuelVolume => $carry->add($delivery->volume_ml),
                FuelVolume::zero(),
            );

            $fuelVolumeEntry->grades()
                ->where('grade', $grade->value)
                ->first()
                ?->forceFill(['added_volume_ml' => $total])
                ->save();
        }
    }
}
