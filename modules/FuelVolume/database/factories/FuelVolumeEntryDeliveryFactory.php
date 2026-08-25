<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\FuelVolume\Enums\FuelGrade;
use Modules\FuelVolume\Models\FuelVolumeEntryDelivery;

/**
 * @extends Factory<FuelVolumeEntryDelivery>
 */
final class FuelVolumeEntryDeliveryFactory extends Factory
{
    protected $model = FuelVolumeEntryDelivery::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // fuel_volume_entry_id: left to ->for($fuelVolumeEntry) at the call site.
            'grade' => FuelGrade::Regular,
            'ticket_number' => 'BOL-'.fake()->unique()->numerify('######'),
            'volume_ml' => FuelVolume::fromLitres((string) fake()->numberBetween(8_000, 13_000)),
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
