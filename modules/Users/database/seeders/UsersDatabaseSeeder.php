<?php

declare(strict_types=1);

namespace Modules\Users\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Core\Enums\Country;
use Modules\Core\Enums\Role;
use Modules\Core\ValueObjects\Money;
use Modules\Users\Enums\EmploymentStatus;
use Modules\Users\Enums\Province;
use Modules\Users\Enums\Relationship;
use Modules\Users\Enums\StatusInCanada;
use Modules\Users\Models\EmployeeConfidential;
use Modules\Users\Models\Team;

/**
 * Local dev only — fills out the 4 accounts CoreDatabaseSeeder/
 * SuperAdminSeeder already create (owner/admin/manager/staff) with full
 * Phase 2 profiles, adds a couple of teams, and one soft-deleted user so
 * the super-admin deleted-records toggle has something to show. Called
 * automatically by CoreDatabaseSeeder's module-seeder convention — see
 * database/seeders/DatabaseSeeder.php.
 */
final class UsersDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $cashiers = Team::query()->firstOrCreate(['name' => 'Cashiers'], ['description' => 'Front counter staff', 'is_active' => true]);
        $overnight = Team::query()->firstOrCreate(['name' => 'Overnight'], ['description' => 'Overnight shift crew', 'is_active' => true]);

        $this->fillProfile('owner@hellodeer.test', $cashiers, 'Store Manager');
        $this->fillProfile('admin@hellodeer.test', $cashiers, 'Assistant Manager');
        $this->fillProfile('manager@hellodeer.test', $overnight, 'Shift Supervisor');
        $this->fillProfile('staff@hellodeer.test', $overnight, 'Cashier');

        $this->createTrashedUser($overnight);
    }

    private function fillProfile(string $email, Team $team, string $position): void
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null || $user->full_legal_name !== null) {
            return; // already filled in on a previous run
        }

        $user->update([
            'full_legal_name' => $user->name,
            'preferred_name' => null,
            'date_of_birth' => '1990-01-01',
            'street_address' => '123 Main Street',
            'postal_code' => 'T2N 1N4',
            'province' => Province::Alberta,
            'country' => Country::Canada,
            'phone' => '4035551234',
            'alternate_phone' => null,
            'ec_name' => 'Jordan Example',
            'ec_relationship' => Relationship::Spouse,
            'ec_street_address' => '456 Side Street',
            'ec_postal_code' => 'T2N 1N4',
            'ec_province' => Province::Alberta,
            'ec_country' => Country::Canada,
            'ec_phone' => '4035555678',
            'ec_alternate_phone' => null,
            'position' => $position,
            'team_id' => $team->id,
            'hire_date' => '2023-01-01',
            'status' => EmploymentStatus::Active,
        ]);

        EmployeeConfidential::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'sin_number' => '046454286',
                'hourly_wage_cents' => Money::fromDollars('20.00'),
                'status_in_canada' => StatusInCanada::Citizen,
                'status_expiry_date' => null,
            ]
        );
    }

    private function createTrashedUser(Team $team): void
    {
        if (User::query()->where('email', 'former-employee@hellodeer.test')->exists()) {
            return;
        }

        $user = User::factory()
            ->role(Role::Staff)
            ->status(EmploymentStatus::Terminated)
            ->create([
                'email' => 'former-employee@hellodeer.test',
                'name' => 'Former Employee',
                'full_legal_name' => 'Former Employee',
                'team_id' => $team->id,
            ]);

        EmployeeConfidential::factory()->create(['user_id' => $user->id]);

        $user->deleteWithReason('Seeded example of a soft-deleted user, for demoing the deleted-records toggle.');
    }
}
