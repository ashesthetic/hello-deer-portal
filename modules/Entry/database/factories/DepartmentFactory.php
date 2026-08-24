<?php

declare(strict_types=1);

namespace Modules\Entry\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;
use Modules\Entry\Models\Department;

/**
 * Test/local-only — pb_departments is never seeded for real, see
 * docs/external-tables.md. This factory exists purely so feature
 * tests have real rows to assert against, backed by the test-only
 * migration in modules/Entry/database/migrations/.
 *
 * The ordinary ->create() is unusable here — Department's
 * Modules\Core\Concerns\ReadOnlyModel blocks every write path,
 * factory-driven or not, by design. Use ->createRaw() instead: it
 * writes through DB::table() directly, never through the Department
 * model, exactly the way the table's real data actually arrives (an
 * external process writing to the table directly, never through this
 * app's ORM at all).
 *
 * @extends Factory<Department>
 */
final class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function createRaw(array $attributes = []): Department
    {
        $row = $this->make($attributes)->getAttributes();

        DB::table('pb_departments')->insert($row);

        /** @var Department */
        return Department::query()->findOrFail($row['department_number']);
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_number' => fake()->unique()->numerify('######'),
            'description' => fake()->unique()->words(2, true),
            'shift_report_flag' => fake()->boolean(),
            'sales_summary_report' => fake()->boolean(),
            'owner' => fake()->name(),
            'bt9000_inventory_control' => null,
            'conexxus_product_code' => null,
            'gift_card_department' => null,
            'age_requirements' => null,
            'default_item' => null,
        ];
    }
}
