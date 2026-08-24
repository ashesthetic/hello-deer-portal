<?php

declare(strict_types=1);

namespace Modules\Entry\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Enums\Terminal;
use Modules\Entry\Models\DailyEntryCardTransaction;

/**
 * Defaults to the pos terminal — pair with ->state(['terminal' =>
 * Terminal::Afd]) for the second row a real DailyEntry always carries.
 * See DailyEntryCardTransaction's own docblock for the brand/column
 * mapping (Modules\Entry\Enums\CardBrand).
 *
 * @extends Factory<DailyEntryCardTransaction>
 */
final class DailyEntryCardTransactionFactory extends Factory
{
    protected $model = DailyEntryCardTransaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // daily_entry_id: left to ->for($dailyEntry) at the call site.
            'terminal' => Terminal::Pos,
            'visa_cents' => Money::fromCents(fake()->numberBetween(5_000, 80_000)),
            'mastercard_cents' => Money::fromCents(fake()->numberBetween(5_000, 80_000)),
            'amex_cents' => Money::fromCents(fake()->numberBetween(0, 20_000)),
            'commercial_cents' => Money::fromCents(fake()->numberBetween(0, 10_000)),
            'up_credit_cents' => Money::fromCents(fake()->numberBetween(0, 5_000)),
            'discover_cents' => Money::fromCents(fake()->numberBetween(0, 3_000)),
            'interac_debit_cents' => Money::fromCents(fake()->numberBetween(10_000, 60_000)),
            'debit_transaction_count' => fake()->numberBetween(20, 120),
            'credit_transaction_count' => fake()->numberBetween(30, 150),
        ];
    }

    public function afd(): self
    {
        return $this->state(fn (): array => ['terminal' => Terminal::Afd]);
    }
}
