<?php

declare(strict_types=1);

namespace Modules\Demo\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Demo\Models\DemoItem;

/**
 * @extends Factory<DemoItem>
 */
final class DemoItemFactory extends Factory
{
    protected $model = DemoItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'quantity' => fake()->numberBetween(1, 100),
            'unit_price_cents' => fake()->numberBetween(99, 9_999),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
