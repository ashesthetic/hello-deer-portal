<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Modules\Core\Support\Stub;

final class MakeModuleMigrationCommand extends Command
{
    protected $signature = 'module:make-migration
        {module : StudlyCase module name, e.g. Entry}
        {name : e.g. create_shifts_table}
        {--create= : Table name, inferred from "create_{table}_table" if omitted}';

    protected $description = 'Create a new "create table" migration inside a module, in deterministic timestamp order';

    public function handle(): int
    {
        $module = Str::studly((string) $this->argument('module'));
        $name = Str::snake((string) $this->argument('name'));

        if (! File::isDirectory(base_path("modules/{$module}"))) {
            $this->components->error("modules/{$module} doesn't exist. Run `php artisan module:make {$module}` first.");

            return self::FAILURE;
        }

        $table = $this->option('create');

        if ($table === null && preg_match('/^create_(.+)_table$/', $name, $matches) === 1) {
            $table = $matches[1];
        }

        if ($table === null) {
            $this->components->error('Specify --create=table_name, or name the migration "create_{table}_table".');

            return self::FAILURE;
        }

        $filename = date('Y_m_d_His')."_{$name}.php";
        $destination = base_path("modules/{$module}/database/migrations/{$filename}");

        File::ensureDirectoryExists(dirname($destination));
        File::put($destination, Stub::render('migration-create.stub', ['table' => $table]));

        $this->components->info("Created modules/{$module}/database/migrations/{$filename}");

        return self::SUCCESS;
    }
}
