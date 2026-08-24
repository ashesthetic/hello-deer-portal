<?php

declare(strict_types=1);

namespace Modules\Entry\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Models\DailyEntrySectionTotal;

/**
 * @extends Factory<DailyEntrySectionTotal>
 */
final class DailyEntrySectionTotalFactory extends Factory
{
    protected $model = DailyEntrySectionTotal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // daily_entry_id: left to ->for($dailyEntry) at the call site.
            'section_id' => fake()->numberBetween(1, 1000),
            'section_name_snapshot' => fake()->words(2, true),
            'sales_cents' => Money::fromCents(fake()->numberBetween(5_000, 100_000)),
            'gst_cents' => Money::fromCents(fake()->numberBetween(250, 5_000)),
        ];
    }
}
