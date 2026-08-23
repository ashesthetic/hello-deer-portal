<?php

declare(strict_types=1);

namespace Modules\Core\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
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
use Modules\Core\Http\Middleware\EnsureMinimumRole;
use Modules\Core\ModuleManager;
use Modules\Core\Services\BusinessDayResolver;
use Modules\Core\Services\CurrentStoreResolver;
use Modules\Core\Services\SettingsStore;
use Modules\Core\Support\AppDate;
use Modules\Core\Support\ModuleServiceProvider;
use Modules\Core\Support\Nav;

/**
 * The one module provider registered statically, in bootstrap/providers.php.
 * Boots the ModuleManager, which discovers and registers every other
 * module. Also the home for Core's own resources (views, migrations,
 * translations, config) and the handful of app-wide concerns — shared
 * Blade components, the module-aware factory name guesser, the 'role.min'
 * middleware alias, and the ability-map Gate registration — that have to
 * live somewhere central. No Gate::before super-admin bypass: SuperAdmin
 * already satisfies every ability by hierarchy (see
 * .claude/rules/authorization.md).
 */
final class CoreServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<int, array{label: string, route: string, ability: string, icon?: string}>
     */
    protected array $navItems = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'home', 'ability' => 'view-dashboard'],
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
        // Core always boots first, so this is the one place that needs
        // to reset Nav's process-static registry — once per fresh
        // Application instance (every HTTP request, and every Pest test,
        // which rebuilds the whole Application) — before any provider,
        // including this one, re-registers its items.
        Nav::reset();

        parent::boot();

        $this->registerAuthRoutes();
        $this->registerSharedComponents();
        $this->registerFactoryNameGuesser();
        $this->registerBladeDirectives();
        $this->registerDateMacros();
        $this->registerRoleMiddleware();
        $this->registerAbilityGates();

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
     * "@localTime($record->created_at)" in views. A thin legacy alias
     * over AppDate::dateTimeMedium() now — <x-datetime> is the
     * documented primary way to render a stored timestamp; this stays
     * working for anything already written against it.
     */
    private function registerBladeDirectives(): void
    {
        Blade::directive('localTime', function (string $expression): string {
            return "<?php echo e(\\Modules\\Core\\Support\\AppDate::dateTimeMedium({$expression})); ?>";
        });
    }

    /**
     * Registers one Carbon macro per config('core.formats') key (e.g.
     * $record->created_at->dateMedium()), plus a handful of AppDate's
     * composite methods. Carbon 3 shares a single macro registry across
     * Carbon and CarbonImmutable (and anything built on either, like
     * Illuminate\Support\Carbon — this app never calls
     * Date::use(CarbonImmutable::class)), so registering against
     * CarbonImmutable here is enough to cover Eloquent's default
     * mutable-Carbon-cast attributes too.
     */
    private function registerDateMacros(): void
    {
        foreach (array_keys(config('core.formats', [])) as $key) {
            CarbonImmutable::macro($key, fn () => AppDate::format($this, $key));
        }

        CarbonImmutable::macro('smart', fn () => AppDate::smart($this));
        CarbonImmutable::macro('relative', fn () => AppDate::relative($this));
        CarbonImmutable::macro('businessDate', fn () => AppDate::businessDateFor($this));
    }

    private function registerRoleMiddleware(): void
    {
        Route::aliasMiddleware('role.min', EnsureMinimumRole::class);
    }

    /**
     * Registers every ability in config('abilities') plus every enabled
     * module's own config("{slug}.abilities", []) as a real Gate.
     * Deferred to $this->app->booted() rather than run directly here:
     * other modules' own boot() methods (which merge their own
     * config/{slug}.php via ModuleServiceProvider::registerConfig(), the
     * only place a module's 'abilities' key gets merged in) run *after*
     * this method — Core's register() calls
     * ModuleManager::registerProviders(), which registers but does not
     * boot every other module, and Laravel only boots every registered
     * provider (in registration order) once every provider's register()
     * has run. $this->app->booted() guarantees every module's config is
     * already merged by the time this runs. See
     * .claude/rules/authorization.md.
     */
    private function registerAbilityGates(): void
    {
        $this->app->booted(function (): void {
            $abilities = config('abilities', []);

            foreach ($this->app->make(ModuleManager::class)->enabled() as $module) {
                $slug = Str::kebab($module['name']);
                $abilities = array_merge($abilities, config("{$slug}.abilities", []));
            }

            foreach ($abilities as $ability => $requirement) {
                Gate::define($ability, static function (?User $user, mixed ...$args) use ($requirement): bool {
                    if (is_array($requirement)) {
                        return (bool) call_user_func($requirement, $user, ...$args);
                    }

                    return $user !== null && $user->hasAtLeast($requirement);
                });
            }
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
