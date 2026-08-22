<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * The one line this file will ever need: CoreDatabaseSeeder seeds
     * Core's own baseline data (store, tax rate, roles) and then
     * dispatches to every other enabled module's own {Name}DatabaseSeeder
     * by convention, if one exists. Adding a module's seed data never
     * means editing this file again.
     */
    public function run(): void
    {
        $this->call(CoreDatabaseSeeder::class);
    }
}
