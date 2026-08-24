<?php

declare(strict_types=1);

namespace Modules\Entry\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\ValueObjects\Percentage;
use Modules\Entry\Models\Section;

/**
 * @extends Factory<Section>
 */
final class SectionFactory extends Factory
{
    protected $model = Section::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'is_active' => true,
            // Signed range — a negative value (a section trading at a
            // loss) is a normal, expected value, not an edge case.
            'profit_percentage_basis_points' => Percentage::fromBasisPoints(fake()->numberBetween(-5000, 5000)),
        ];
    }
}
