<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Core\Services\BusinessDayResolver;
use Modules\Core\ValueObjects\FuelPrice;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\Core\ValueObjects\ProductHeight;
use Modules\FuelVolume\Enums\FuelGrade;
use Modules\FuelVolume\Models\FuelVolumeEntry;
use Modules\FuelVolume\Models\FuelVolumeEntryDelivery;
use Modules\FuelVolume\Models\FuelVolumeEntryGrade;

/**
 * A month of FuelVolumeEntry data for local development — plausible
 * day-over-day TC volume decline per grade, one delivery day per grade
 * (a bump up in volume plus a matching FuelVolumeEntryDelivery ticket),
 * one draft, one soft-deleted, so every screen has something real to
 * show. Idempotent on business_date the same way EntryDatabaseSeeder is:
 * a date that already has an active-or-trashed entry is skipped, so
 * re-running `php artisan db:seed` doesn't duplicate a month or trip the
 * (store_id, business_date) uniqueness constraint. Volume/price/height
 * carry from one day to the next via $previousVolume — a skipped
 * (already-seeded) day doesn't update that running state, so a partial
 * re-run's curve is only exactly continuous on a fresh database, which
 * is the case this seeder is actually meant for.
 */
final class FuelVolumeDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('email', 'owner@hellodeer.test')->first()
            ?? User::query()->first();

        if ($owner === null) {
            $this->command->warn('FuelVolumeDatabaseSeeder: no user found to attribute fuel volume entries to — skipping.');

            return;
        }

        // Anchor once, then pure date arithmetic on the result — the same
        // "one ->today() call, then subDays()" pattern EntryDatabaseSeeder
        // already uses (.claude/rules/datetime.md).
        $anchor = app(BusinessDayResolver::class)->today()->date;

        $previousVolume = [
            FuelGrade::Regular->value => FuelVolume::fromLitres('25000.000'),
            FuelGrade::Premium->value => FuelVolume::fromLitres('12000.000'),
            FuelGrade::Diesel->value => FuelVolume::fromLitres('16000.000'),
        ];

        $price = [
            FuelGrade::Regular->value => FuelPrice::fromDollarsPerLitre('1.459'),
            FuelGrade::Premium->value => FuelPrice::fromDollarsPerLitre('1.599'),
            FuelGrade::Diesel->value => FuelPrice::fromDollarsPerLitre('1.549'),
        ];

        // One delivery day per grade, spread across the month so no two
        // land on the same day.
        $deliveryDaysAgo = [
            FuelGrade::Regular->value => 24,
            FuelGrade::Premium->value => 17,
            FuelGrade::Diesel->value => 9,
        ];

        $created = 0;

        for ($daysAgo = 30; $daysAgo >= 1; $daysAgo--) {
            $businessDate = $anchor->subDays($daysAgo);

            // withTrashed() — this dedup check must also see the one
            // deliberately soft-deleted seeded entry (daysAgo === 15
            // below), or every re-run would create and re-trash a fresh
            // duplicate for that date instead of leaving the original
            // alone.
            if (FuelVolumeEntry::query()->withTrashed()->where('business_date', $businessDate->toDateString())->exists()) {
                continue;
            }

            $factory = FuelVolumeEntry::factory();
            $factory = $daysAgo === 3 ? $factory->draft() : $factory;

            $fuelVolumeEntry = $factory->create([
                'business_date' => $businessDate,
                'created_by' => $owner->id,
            ]);

            foreach (FuelGrade::cases() as $grade) {
                $dispensed = FuelVolume::fromLitres((string) fake()->numberBetween(400, 900));
                $delivered = $daysAgo === $deliveryDaysAgo[$grade->value]
                    ? FuelVolume::fromLitres((string) fake()->numberBetween(9_000, 13_000))
                    : FuelVolume::zero();

                $currentVolume = $previousVolume[$grade->value]->add($delivered)->subtract($dispensed);
                $heightCm = round($currentVolume->thousandths() / 100_000, 2);

                $gradeRow = FuelVolumeEntryGrade::factory()
                    ->for($fuelVolumeEntry)
                    ->create([
                        'grade' => $grade,
                        'tc_volume_ml' => $currentVolume,
                        'product_height_mm_tenths' => ProductHeight::fromCentimetres($heightCm),
                        'price_per_litre_mills' => $price[$grade->value],
                    ]);

                if (! $delivered->isZero()) {
                    FuelVolumeEntryDelivery::factory()
                        ->for($fuelVolumeEntry)
                        ->create([
                            'grade' => $grade,
                            'volume_ml' => $delivered,
                        ]);

                    // added_volume_ml is a materialized rollup, not
                    // mass-assignable (see FuelVolumeEntryGrade's own
                    // $fillable docblock) — forceFill it directly,
                    // rather than routing this dev seeder through
                    // FuelVolumeEntryService just to get the same write
                    // FuelVolumeEntryService::rewriteAddedVolumeRollup()
                    // would otherwise do.
                    $gradeRow->forceFill(['added_volume_ml' => $delivered])->save();
                }

                $previousVolume[$grade->value] = $currentVolume;
            }

            if ($daysAgo === 15) {
                $fuelVolumeEntry->deleteWithReason('Seeded example — demonstrates the deleted-records view.');
            }

            $created++;
        }

        $this->command->info("FuelVolumeDatabaseSeeder: seeded {$created} fuel volume entries (skipped dates that already had one).");
    }
}
