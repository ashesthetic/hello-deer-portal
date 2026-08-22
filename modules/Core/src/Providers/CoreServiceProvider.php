<?php

declare(strict_types=1);

namespace Modules\Core\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Core\Console\Commands\MakeModuleControllerCommand;
use Modules\Core\Console\Commands\MakeModuleMigrationCommand;
use Modules\Core\Console\Commands\MakeModuleModelCommand;
use Modules\Core\Console\Commands\MakeModuleServiceCommand;
use Modules\Core\Console\Commands\ModuleCacheCommand;
use Modules\Core\Console\Commands\ModuleClearCommand;
use Modules\Core\Console\Commands\ModuleDisableCommand;
use Modules\Core\Console\Commands\ModuleEnableCommand;
use Modules\Core\Console\Commands\ModuleListCommand;
use Modules\Core\Console\Commands\ModuleMakeCommand;
use Modules\Core\Contracts\CurrentStore;
use Modules\Core\ModuleManager;
use Modules\Core\Services\BusinessDayResolver;
use Modules\Core\Services\CurrentStoreResolver;
use Modules\Core\Services\SettingsStore;
use Modules\Core\Support\ModuleServiceProvider;

/**
 * The one module provider registered statically, in bootstrap/providers.php.
 * Boots the ModuleManager, which discovers and registers every other
 * module. Also the home for Core's own resources (views, migrations,
 * translations, config) and the handful of app-wide concerns — shared
 * Blade components, the module-aware factory name guesser, the "owner"
 * role's Gate bypass — that have to live somewhere central.
 */
final class CoreServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<int, array{label: string, route: string, icon?: string}>
     */
    protected array $navItems = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'home'],
    ];

    public function register(): void
    {
        $this->app->singleton(ModuleManager::class, fn (Application $app): ModuleManager => new ModuleManager($app));
        $this->app->bind(CurrentStore::class, CurrentStoreResolver::class);
        $this->app->singleton(SettingsStore::class);
        $this->app->singleton(BusinessDayResolver::class);

        // Discover and register every other enabled module's provider.
        // Core itself is skipped by ModuleManager (already registering).
        $this->app->make(ModuleManager::class)->registerProviders();
    }

    public function boot(): void
    {
        parent::boot();

        $this->registerAuthRoutes();
        $this->registerSharedComponents();
        $this->registerFactoryNameGuesser();
        $this->registerBladeDirectives();

        Gate::before(fn ($user, string $ability) => $user->hasRole('owner') ? true : null);

        if ($this->app->runningInConsole()) {
            $this->commands([
                ModuleMakeCommand::class,
                ModuleListCommand::class,
                ModuleEnableCommand::class,
                ModuleDisableCommand::class,
                ModuleCacheCommand::class,
                ModuleClearCommand::class,
                MakeModuleControllerCommand::class,
                MakeModuleModelCommand::class,
                MakeModuleServiceCommand::class,
                MakeModuleMigrationCommand::class,
            ]);
        }
    }

    protected function moduleName(): string
    {
        return 'Core';
    }

    /**
     * Core deliberately has no business routes wrapped the standard way
     * (web+auth+"core" prefix) — routes/web.php stays empty. Its one
     * exception is registerAuthRoutes() below: unauthenticated
     * login/logout endpoints, which must live at the bare root, not
     * behind auth or a module prefix.
     */
    protected function registerRoutes(): void {}

    private function registerAuthRoutes(): void
    {
        $path = $this->modulePath('routes/auth.php');

        if (is_file($path)) {
            Route::middleware('web')->group($path);
        }
    }

    private function registerSharedComponents(): void
    {
        Blade::anonymousComponentPath($this->modulePath('resources/views/components'));
    }

    /**
     * Registers the localTime Blade directive — used as
     * "@localTime($record->created_at)" in views. Everything is stored
     * UTC; this is the one sanctioned way to render a stored timestamp
     * in local time.
     */
    private function registerBladeDirectives(): void
    {
        Blade::directive('localTime', function (string $expression): string {
            return "<?php echo e(({$expression})?->clone()?->setTimezone(config('core.display_timezone'))?->format('M j, Y g:i A')); ?>";
        });
    }

    /**
     * Modules\{Module}\Models\{Name} -> Modules\{Module}\Database\Factories\{Name}Factory,
     * mirroring Laravel's own App\Models\ -> Database\Factories\ default
     * for everything outside modules/.
     */
    private function registerFactoryNameGuesser(): void
    {
        Factory::guessFactoryNamesUsing(function (string $modelName): string {
            if (str_starts_with($modelName, 'Modules\\')) {
                /** @var string $factoryClass */
                $factoryClass = preg_replace(
                    '/^Modules\\\\([^\\\\]+)\\\\Models\\\\/',
                    'Modules\\\\$1\\\\Database\\\\Factories\\\\',
                    $modelName
                );

                return $factoryClass.'Factory';
            }

            $appNamespace = $this->app->getNamespace();
            $modelName = str_starts_with($modelName, $appNamespace.'Models\\')
                ? Str::after($modelName, $appNamespace.'Models\\')
                : Str::after($modelName, $appNamespace);

            // Laravel's own default: Database\Factories\, never prefixed
            // with the app namespace.
            return 'Database\\Factories\\'.$modelName.'Factory';
        });
    }
}
