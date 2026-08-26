<?php

declare(strict_types=1);

namespace Modules\Employee\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\Support\AppDate;
use Modules\Employee\Models\Schedule;
use Modules\Employee\Models\ScheduleShift;

/**
 * @extends Factory<ScheduleShift>
 */
final class ScheduleShiftFactory extends Factory
{
    protected $model = ScheduleShift::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'schedule_id' => Schedule::factory(),
            'user_id' => User::factory(),
            'shift_date' => AppDate::today(),
            'starts_at' => '09:00:00',
            'ends_at' => '17:00:00',
            'notes' => null,
        ];
    }

    /**
     * 10:00pm to 6:30am — crosses midnight, 8.5 hours.
     */
    public function overnight(): static
    {
        return $this->state(fn (): array => [
            'starts_at' => '22:00:00',
            'ends_at' => '06:30:00',
        ]);
    }
}
