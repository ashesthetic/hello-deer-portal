<?php

declare(strict_types=1);

namespace Modules\Core\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Core\Models\TaxRate;
use Modules\Core\ModuleManager;

/**
 * Seeds Core's own baseline data, then dispatches to every other enabled
 * module's own {Name}DatabaseSeeder by convention, if one exists —
 * see database/seeders/DatabaseSeeder.php.
 */
final class CoreDatabaseSeeder extends Seeder
{
    public function run(ModuleManager $modules): void
    {
        $store = Store::query()->firstOrCreate(
            ['id' => (int) config('core.default_store_id', 1)],
            ['name' => 'Hello Deer Convenience Store & Gas Station', 'timezone' => config('core.display_timezone'), 'is_active' => true]
        );

        // 5% GST, no Alberta PST — effective since GST's last federal rate
        // change (Jan 1, 2008). Real tax-calculation logic still doesn't
        // exist; this just gives Entry a rate to read once it does.
        TaxRate::query()->firstOrCreate(
            ['code' => 'GST', 'jurisdiction' => 'CA-AB', 'effective_from' => '2008-01-01'],
            ['name' => 'GST', 'rate_basis_points' => 500, 'is_active' => true]
        );

        $this->call(SuperAdminSeeder::class);

        if (app()->environment('local')) {
            foreach ([
                'admin@hellodeer.test' => Role::Admin,
                'manager@hellodeer.test' => Role::Manager,
                'staff@hellodeer.test' => Role::Staff,
            ] as $email => $role) {
                User::query()->firstOrCreate(
                    ['email' => $email],
                    ['name' => ucfirst($role->value), 'password' => 'password', 'store_id' => $store->id, 'role' => $role]
                );
            }
        }

        foreach ($modules->enabled() as $module) {
            $seederClass = "Modules\\{$module['name']}\\Database\\Seeders\\{$module['name']}DatabaseSeeder";

            if (class_exists($seederClass)) {
                $this->call($seederClass);
            }
        }
    }
}
