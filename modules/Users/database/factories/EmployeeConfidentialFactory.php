<?php

declare(strict_types=1);

namespace Modules\Users\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\ValueObjects\Money;
use Modules\Users\Enums\StatusInCanada;
use Modules\Users\Models\EmployeeConfidential;

/**
 * @extends Factory<EmployeeConfidential>
 */
final class EmployeeConfidentialFactory extends Factory
{
    protected $model = EmployeeConfidential::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // A valid-Luhn 9-digit test SIN, never a real one — 046454286 is
        // the standard Canadian test SIN used across this codebase (see
        // Modules\Users\Rules\Sin's own test coverage).
        return [
            'user_id' => User::factory(),
            'sin_number' => '046454286',
            // Money::fromCents(), not a bare int — MoneyCast::set()
            // interprets a raw scalar as *dollars*
            // (Money::fromDollars()), so a bare int here would silently
            // store 100x too many cents. Passing a Money instance
            // directly skips that interpretation.
            'hourly_wage_cents' => Money::fromCents(fake()->numberBetween(1600, 3500)),
            'status_in_canada' => StatusInCanada::Citizen,
            'status_expiry_date' => null,
        ];
    }

    public function withStatusInCanada(StatusInCanada $status, ?string $expiry = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status_in_canada' => $status,
            'status_expiry_date' => $expiry ?? ($status->requiresStatusExpiry() ? now()->addYear()->format('Y-m-d') : null),
        ]);
    }
}
