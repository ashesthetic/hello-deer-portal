<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Modules\Core\Support\Stub;

final class MakeModuleModelCommand extends Command
{
    protected $signature = 'module:make-model {module : StudlyCase module name, e.g. Entry} {name : Model name, e.g. FuelDelivery}';

    protected $description = 'Create a new Eloquent model inside a module (with BelongsToStore, SoftDeletes, and an Operational audit tier already applied — auditing itself needs no trait)';

    public function handle(): int
    {
        $module = Str::studly((string) $this->argument('module'));
        $name = Str::studly((string) $this->argument('name'));

        if (! File::isDirectory(base_path("modules/{$module}"))) {
            $this->components->error("modules/{$module} doesn't exist. Run `php artisan module:make {$module}` first.");

            return self::FAILURE;
        }

        $destination = base_path("modules/{$module}/src/Models/{$name}.php");

        if (File::exists($destination)) {
            $this->components->error("{$name} already exists in {$module}.");

            return self::FAILURE;
        }

        File::ensureDirectoryExists(dirname($destination));
        File::put($destination, Stub::render('model.stub', ['StudlyModule' => $module, 'StudlyName' => $name]));

        $this->components->info("Created modules/{$module}/src/Models/{$name}.php");

        return self::SUCCESS;
    }
}
