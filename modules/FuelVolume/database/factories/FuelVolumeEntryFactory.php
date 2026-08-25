<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\FuelVolume\Enums\FuelVolumeEntryStatus;
use Modules\FuelVolume\Models\FuelVolumeEntry;

/**
 * @extends Factory<FuelVolumeEntry>
 */
final class FuelVolumeEntryFactory extends Factory
{
    protected $model = FuelVolumeEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // store_id: left to BelongsToStore's auto-fill on create.
            // business_date: left to HasBusinessDate's auto-fill unless
            // the caller (typically FuelVolumeDatabaseSeeder, spreading
            // entries across a month) overrides it explicitly.
            'created_by' => User::factory(),
            'status' => FuelVolumeEntryStatus::Complete,
            'notes' => null,
        ];
    }

    public function draft(): self
    {
        return $this->state(fn (): array => ['status' => FuelVolumeEntryStatus::Draft]);
    }
}
