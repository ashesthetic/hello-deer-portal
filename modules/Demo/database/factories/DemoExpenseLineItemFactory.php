<?php

declare(strict_types=1);

namespace Modules\Demo\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\ValueObjects\Money;
use Modules\Demo\Models\DemoExpenseLineItem;

/**
 * @extends Factory<DemoExpenseLineItem>
 */
final class DemoExpenseLineItemFactory extends Factory
{
    protected $model = DemoExpenseLineItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'description' => fake()->words(3, true),
            'amount_cents' => Money::fromCents(fake()->numberBetween(100, 10_000)),
        ];
    }
}
