<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Modules\Core\Support\Stub;

final class MakeModuleControllerCommand extends Command
{
    protected $signature = 'module:make-controller {module : StudlyCase module name, e.g. Entry} {name : Controller name, e.g. DailyData}';

    protected $description = 'Create a new controller inside a module';

    public function handle(): int
    {
        $module = Str::studly((string) $this->argument('module'));
        $name = Str::studly((string) $this->argument('name'));

        if (! File::isDirectory(base_path("modules/{$module}"))) {
            $this->components->error("modules/{$module} doesn't exist. Run `php artisan module:make {$module}` first.");

            return self::FAILURE;
        }

        $destination = base_path("modules/{$module}/src/Http/Controllers/{$name}Controller.php");

        if (File::exists($destination)) {
            $this->components->error("{$name}Controller already exists in {$module}.");

            return self::FAILURE;
        }

        File::ensureDirectoryExists(dirname($destination));
        File::put($destination, Stub::render('controller.stub', ['StudlyModule' => $module, 'StudlyName' => $name]));

        $this->components->info("Created modules/{$module}/src/Http/Controllers/{$name}Controller.php");

        return self::SUCCESS;
    }
}
