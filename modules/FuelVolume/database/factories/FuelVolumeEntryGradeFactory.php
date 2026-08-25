<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\ValueObjects\FuelPrice;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\Core\ValueObjects\ProductHeight;
use Modules\FuelVolume\Enums\FuelGrade;
use Modules\FuelVolume\Models\FuelVolumeEntryGrade;

/**
 * Defaults to Regular — pair with ->premium()/->diesel() for the other
 * two rows a real FuelVolumeEntry always carries. Height is derived from
 * volume by a made-up-but-fixed tank constant (litres / 100) rather than
 * fully independent of it, so a factory-made row doesn't itself misreport
 * a dip reading that disagrees with its own TC volume.
 *
 * @extends Factory<FuelVolumeEntryGrade>
 */
final class FuelVolumeEntryGradeFactory extends Factory
{
    protected $model = FuelVolumeEntryGrade::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $volume = FuelVolume::fromLitres((string) fake()->numberBetween(6_000, 20_000));
        $heightCm = round($volume->thousandths() / 100_000, 2);

        return [
            // fuel_volume_entry_id: left to ->for($fuelVolumeEntry) at the call site.
            // added_volume_ml: deliberately not set here — it's a
            // materialized rollup (see the model's own $fillable
            // docblock), not mass-assignable, so a caller that needs a
            // non-zero value forceFill()s it after create(), the same
            // way FuelVolumeDatabaseSeeder does on a delivery day.
            'grade' => FuelGrade::Regular,
            'tc_volume_ml' => $volume,
            'product_height_mm_tenths' => ProductHeight::fromCentimetres($heightCm),
            'price_per_litre_mills' => FuelPrice::fromDollarsPerLitre((string) fake()->randomFloat(3, 1.40, 1.65)),
        ];
    }

    public function premium(): self
    {
        return $this->state(fn (): array => ['grade' => FuelGrade::Premium]);
    }

    public function diesel(): self
    {
        return $this->state(fn (): array => ['grade' => FuelGrade::Diesel]);
    }
}
