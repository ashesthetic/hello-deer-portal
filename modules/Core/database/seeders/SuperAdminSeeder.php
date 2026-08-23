<?php

declare(strict_types=1);

namespace Modules\Core\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Core\Enums\Role;

/**
 * Creates the one super_admin every environment needs, from
 * config('core.super_admin') — env-driven, safe to re-run anywhere
 * (firstOrCreate by email), unlike the other seeded dev accounts in
 * CoreDatabaseSeeder, which are gated behind app()->environment('local').
 */
final class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{name: string, email: string, password: string} $config */
        $config = config('core.super_admin');

        User::query()->firstOrCreate(
            ['email' => $config['email']],
            [
                'name' => $config['name'],
                'password' => $config['password'],
                'store_id' => (int) config('core.default_store_id', 1),
                'role' => Role::SuperAdmin,
            ]
        );
    }
}
