<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Core\Enums\Country;
use Modules\Core\Enums\Role;
use Modules\Users\Enums\EmploymentStatus;
use Modules\Users\Enums\Province;
use Modules\Users\Enums\Relationship;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $legalName = fake()->name();

        return [
            'name' => $legalName,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::Staff,
            'is_active' => true,

            'full_legal_name' => $legalName,
            'preferred_name' => null,
            'date_of_birth' => fake()->dateTimeBetween('-60 years', '-16 years')->format('Y-m-d'),

            'street_address' => fake()->streetAddress(),
            'postal_code' => 'T2N 1N4',
            'province' => Province::Alberta,
            'country' => Country::Canada,
            'phone' => fake()->numerify('403#######'),
            'alternate_phone' => null,

            'ec_name' => fake()->name(),
            'ec_relationship' => fake()->randomElement(Relationship::cases()),
            'ec_street_address' => fake()->streetAddress(),
            'ec_postal_code' => 'T2N 1N4',
            'ec_province' => Province::Alberta,
            'ec_country' => Country::Canada,
            'ec_phone' => fake()->numerify('403#######'),
            'ec_alternate_phone' => null,

            'position' => fake()->randomElement(config('users.positions', ['Cashier'])),
            'team_id' => null,
            'hire_date' => fake()->dateTimeBetween('-5 years', 'now')->format('Y-m-d'),
            'photo_path' => null,
            'status' => EmploymentStatus::Active,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function role(Role $role): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => $role,
        ]);
    }

    public function status(EmploymentStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
