<?php

declare(strict_types=1);

namespace Modules\Demo\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\ValueObjects\Money;
use Modules\Demo\Models\DemoExpense;

/**
 * @extends Factory<DemoExpense>
 */
final class DemoExpenseFactory extends Factory
{
    protected $model = DemoExpense::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_name' => fake()->company(),
            // Money::fromCents(), not a raw int — MoneyCast::set()
            // treats a raw scalar as DOLLARS (Money::fromDollars()), so
            // a bare int here would silently be 100x too large.
            'amount_cents' => Money::fromCents(fake()->numberBetween(500, 50_000)),
        ];
    }
}
