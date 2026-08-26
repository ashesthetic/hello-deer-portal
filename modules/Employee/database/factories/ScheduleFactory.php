<?php

declare(strict_types=1);

namespace Modules\Employee\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Support\AppDate;
use Modules\Core\ValueObjects\ScheduleWeek;
use Modules\Employee\Enums\ScheduleStatus;
use Modules\Employee\Models\Schedule;

/**
 * @extends Factory<Schedule>
 */
final class ScheduleFactory extends Factory
{
    protected $model = Schedule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'week_start_date' => ScheduleWeek::current()->startDate,
            'status' => ScheduleStatus::Draft,
            'notes' => null,
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }

    public function forWeek(ScheduleWeek $week): static
    {
        return $this->state(fn (): array => ['week_start_date' => $week->startDate]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => ScheduleStatus::Published,
            'published_at' => AppDate::now(),
            'published_by' => User::factory(),
        ]);
    }
}
