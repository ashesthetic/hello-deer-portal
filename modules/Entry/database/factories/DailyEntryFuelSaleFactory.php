<?php

declare(strict_types=1);

namespace Modules\Entry\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Enums\FuelGrade;
use Modules\Entry\Models\DailyEntryFuelSale;

/**
 * Defaults to Regular — pair with ->state(['grade' => FuelGrade::Diesel])
 * etc. for the other three rows a real DailyEntry always carries. Volume
 * and sale default to a plausible, internally-consistent pump price
 * (~$1.45-$1.60/L) rather than fully independent random values, so a
 * factory-made row doesn't itself misreport an implausible average price
 * — see DailyEntryFuelSale::avg_price.
 *
 * @extends Factory<DailyEntryFuelSale>
 */
final class DailyEntryFuelSaleFactory extends Factory
{
    protected $model = DailyEntryFuelSale::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $volume = FuelVolume::fromLitres((string) fake()->numberBetween(200, 2_000));
        $pricePerLitreCents = fake()->numberBetween(145, 160);
        $sale = Money::fromCents(intdiv($volume->thousandths() * $pricePerLitreCents, 1_000));

        return [
            // daily_entry_id: left to ->for($dailyEntry) at the call site.
            'grade' => FuelGrade::Regular,
            'volume_thousandths' => $volume,
            'sale_cents' => $sale,
        ];
    }

    public function midgrade(): self
    {
        return $this->state(fn (): array => ['grade' => FuelGrade::Midgrade]);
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
