<?php

declare(strict_types=1);

namespace Modules\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Modules\Core\Support\Stub;

final class ModuleMakeCommand extends Command
{
    protected $signature = 'module:make {name : StudlyCase module name, e.g. Entry}';

    protected $description = 'Scaffold a new module from Core\'s stubs';

    public function handle(): int
    {
        $studly = Str::studly((string) $this->argument('name'));
        $kebab = Str::kebab($studly);
        $modulePath = base_path("modules/{$studly}");

        if (File::isDirectory($modulePath)) {
            $this->components->error("modules/{$studly} already exists.");

            return self::FAILURE;
        }

        $replacements = ['StudlyName' => $studly, 'kebabName' => $kebab];

        $this->makeDirectories($modulePath);
        $this->putStub("{$modulePath}/module.json", 'module.json.stub', $replacements);
        $this->putStub("{$modulePath}/src/Providers/{$studly}ServiceProvider.php", 'provider.stub', $replacements);
        $this->putStub("{$modulePath}/routes/web.php", 'routes-web.stub', $replacements);
        $this->putStub("{$modulePath}/routes/api.php", 'routes-api.stub', $replacements);
        $this->putStub("{$modulePath}/config/{$kebab}.php", 'config.stub', $replacements);
        $this->putStub("{$modulePath}/resources/lang/en/{$kebab}.php", 'lang.stub', $replacements);
        $this->putStub("{$modulePath}/tests/Feature/{$studly}ModuleTest.php", 'test-feature.stub', $replacements);

        File::put("{$modulePath}/database/migrations/.gitkeep", '');
        File::put("{$modulePath}/database/factories/.gitkeep", '');
        File::put("{$modulePath}/database/seeders/.gitkeep", '');
        File::put("{$modulePath}/resources/views/.gitkeep", '');

        $this->components->info("Module [{$studly}] created at modules/{$studly}.");
        $this->components->bulletList([
            "Route/view/translation prefix: {$kebab}",
            'Enabled by default — visible immediately, no bootstrap/providers.php edit needed.',
            'Run `php artisan module:cache` before deploying so production skips the filesystem scan.',
        ]);

        return self::SUCCESS;
    }

    private function makeDirectories(string $modulePath): void
    {
        $directories = [
            'src/Providers', 'src/Http/Controllers', 'src/Http/Requests', 'src/Http/Middleware',
            'src/Models', 'src/Services', 'src/Actions', 'src/Repositories', 'src/Contracts',
            'src/Events', 'src/Listeners', 'src/Jobs', 'src/Policies', 'src/Enums', 'src/DTOs',
            'routes', 'database/migrations', 'database/factories', 'database/seeders',
            'resources/views', 'resources/lang/en', 'resources/js', 'resources/css',
            'config', 'tests/Feature', 'tests/Unit',
        ];

        foreach ($directories as $directory) {
            File::ensureDirectoryExists("{$modulePath}/{$directory}");
        }
    }

    /**
     * @param  array<string, string>  $replacements
     */
    private function putStub(string $destination, string $stub, array $replacements): void
    {
        File::ensureDirectoryExists(dirname($destination));
        File::put($destination, Stub::render($stub, $replacements));
    }
}
