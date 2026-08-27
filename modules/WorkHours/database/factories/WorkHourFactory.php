<?php

declare(strict_types=1);

namespace Modules\WorkHours\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\WorkHours\Enums\WorkHourSource;
use Modules\WorkHours\Models\WorkHour;

/**
 * @extends Factory<WorkHour>
 */
final class WorkHourFactory extends Factory
{
    protected $model = WorkHour::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // store_id: left to BelongsToStore's auto-fill on create.
            'user_id' => User::factory(),
            'work_date' => now()->toDateString(),
            'worked_minutes' => fake()->numberBetween(240, 480),
            'scheduled_minutes' => null,
            'source' => WorkHourSource::Manual,
            'schedule_id' => null,
            'adjusted_at' => null,
            'adjusted_by' => null,
            'notes' => null,
            'created_by' => User::factory(),
        ];
    }

    public function fromSchedule(?int $scheduleId): self
    {
        return $this->state(fn (): array => [
            'source' => WorkHourSource::Schedule,
            'schedule_id' => $scheduleId,
        ]);
    }

    public function adjusted(): self
    {
        return $this->state(fn (array $attributes): array => [
            'adjusted_at' => now(),
            'adjusted_by' => $attributes['created_by'] ?? User::factory(),
        ]);
    }
}
