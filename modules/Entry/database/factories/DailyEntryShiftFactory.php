<?php

declare(strict_types=1);

namespace Modules\Entry\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Entry\Models\DailyEntryShift;

/**
 * @extends Factory<DailyEntryShift>
 */
final class DailyEntryShiftFactory extends Factory
{
    protected $model = DailyEntryShift::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // daily_entry_id: left to ->for($dailyEntry) at the call site —
            // same convention as every other cascade-child factory in this
            // app (e.g. DemoExpenseLineItemFactory).
            'shift_number' => (string) fake()->unique()->numberBetween(1000, 9999),
            'sort_order' => 0,
        ];
    }
}
