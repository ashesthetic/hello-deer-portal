<?php

declare(strict_types=1);

namespace Modules\Entry\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Models\DailyEntryCategorySale;

/**
 * Fake, made-up department/section snapshot values by default — fine
 * for a unit test that only cares about the money columns. A seeder or
 * a test exercising the snapshot behaviour itself overrides
 * department_id/department_name_snapshot/department_number_snapshot/
 * section_id_snapshot/section_name_snapshot with real values read
 * through DepartmentRepositoryContract, per this table's own migration
 * docblock — a factory never invents department data that should have
 * come from a real lookup.
 *
 * @extends Factory<DailyEntryCategorySale>
 */
final class DailyEntryCategorySaleFactory extends Factory
{
    protected $model = DailyEntryCategorySale::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = (string) fake()->unique()->numberBetween(100000, 999999);

        return [
            // daily_entry_id: left to ->for($dailyEntry) at the call site.
            'department_id' => $number,
            'department_name_snapshot' => fake()->word(),
            'department_number_snapshot' => $number,
            'section_id_snapshot' => null,
            'section_name_snapshot' => null,
            'sales_cents' => Money::fromCents(fake()->numberBetween(1_000, 50_000)),
            'gst_cents' => Money::fromCents(fake()->numberBetween(50, 2_500)),
            'item_count' => fake()->numberBetween(1, 100),
        ];
    }
}
