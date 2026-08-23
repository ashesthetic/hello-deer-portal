<?php

declare(strict_types=1);

namespace Modules\Core\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Core\Console\Commands\AuditCoverageCommand;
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
use Modules\Core\Console\Commands\PurgeReferenceAuditsCommand;
use Modules\Core\Console\Commands\SoftDeleteCoverageCommand;
use Modules\Core\Contracts\CurrentStore;
use Modules\Core\Http\Middleware\EnsureMinimumRole;
use Modules\Core\Listeners\AuditEloquentEvents;
use Modules\Core\ModuleManager;
use Modules\Core\Services\BusinessDayResolver;
use Modules\Core\Services\CurrentStoreResolver;
use Modules\Core\Services\SettingsStore;
use Modules\Core\Support\AppDate;
use Modules\Core\Support\AuditActor;
use Modules\Core\Support\AuditSource;
use Modules\Core\Support\ConsoleContext;
use Modules\Core\Support\CorrelationId;
use Modules\Core\Support\DeletedRecordsVisibility;
use Modules\Core\Support\DeletionReasonContext;
use Modules\Core\Support\JobActorContext;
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
        ['label' => 'Audit Log', 'route' => 'audit-log.index', 'icon' => 'shield-check', 'ability' => 'view-audit-log'],
    ];

    public function register(): void
    {
        $this->app->singleton(ModuleManager::class, fn (Application $app): ModuleManager => new ModuleManager($app));
        $this->app->bind(CurrentStore::class, CurrentStoreResolver::class);
        $this->app->singleton(SettingsStore::class);
        $this->app->singleton(BusinessDayResolver::class);

        // Auditing's request/process-scoped state — one instance per
        // Application lifetime, matching PHP's shared-nothing request
        // model. See .claude/rules/auditing.md.
        $this->app->singleton(CorrelationId::class);
        $this->app->singleton(AuditSource::class);
        $this->app->singleton(ConsoleContext::class);
        $this->app->singleton(JobActorContext::class);
        $this->app->singleton(AuditActor::class);

        // Soft-delete request-scoped state — one instance per Application
        // lifetime, the same reasoning as CorrelationId/AuditActor above:
        // this app runs classic PHP-FPM (no Octane), so every real
        // request already gets a brand-new Application/container from
        // scratch, which is what actually makes this "per-request, never
        // sticky" — not a special container-binding type. (A test
        // simulating two requests within one Pest test method has to
        // reset this explicitly between them for the same reason — see
        // DeletedRecordsVisibilityTest.) See .claude/rules/soft-deletes.md.
        $this->app->singleton(DeletedRecordsVisibility::class);
        $this->app->singleton(DeletionReasonContext::class);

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
        $this->registerAuditRoutes();
        $this->registerSharedComponents();
        $this->registerFactoryNameGuesser();
        $this->registerBladeDirectives();
        $this->registerDateMacros();
        $this->registerRoleMiddleware();
        $this->registerAbilityGates();
        $this->mergeConfigFrom($this->modulePath('config/audit.php'), 'audit');
        $this->registerAuditListener();
        $this->registerAuditConsoleContext();
        $this->registerAuditQueueContext();
        $this->registerSchemaMacros();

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
                AuditCoverageCommand::class,
                PurgeReferenceAuditsCommand::class,
                SoftDeleteCoverageCommand::class,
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
     * The global audit browser + the per-record history AJAX endpoint —
     * hosted in Core rather than a "Tools" module (CLAUDE.md bans
     * scaffolding a stub module ahead of need). A second, dedicated route
     * file, same pattern as registerAuthRoutes() above, since Core's own
     * registerRoutes() is deliberately a no-op.
     */
    private function registerAuditRoutes(): void
    {
        $path = $this->modulePath('routes/audit.php');

        if (is_file($path)) {
            Route::middleware(['web', 'auth'])->prefix('audit-log')->name('audit-log.')->group($path);
        }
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
     * The auditing system's one entry point — a global wildcard listener
     * catching every Eloquent model's create/update/delete/restore/
     * force-delete, present and future, with no per-model trait. See
     * .claude/rules/auditing.md.
     */
    private function registerAuditListener(): void
    {
        Event::listen('eloquent.*', AuditEloquentEvents::class);
    }

    /**
     * One correlation ID per Artisan invocation, and the running
     * command's name for AuditActor's console-actor fallback ("System
     * (audit:purge-reference)") — see .claude/rules/auditing.md. The
     * web/api equivalent is Modules\Core\Http\Middleware\
     * StampCorrelationId, registered globally in bootstrap/app.php (has
     * to run before any module's route middleware, which no per-module
     * hook reaches). The queue equivalent is registerAuditQueueContext()
     * below.
     */
    private function registerAuditConsoleContext(): void
    {
        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            $this->app->make(CorrelationId::class)->set((string) Str::uuid());
            $this->app->make(AuditSource::class)->set('console');
            $this->app->make(ConsoleContext::class)->startCommand($event->command ?? 'unknown');
        });
    }

    /**
     * One correlation ID per queued job, for every job regardless of
     * whether it opts into actor attribution — see
     * Modules\Core\Jobs\Middleware\StampAuditActor for the (forward-
     * looking, opt-in) actor half. This app has no queue/job
     * infrastructure in use today (zero ShouldQueue classes exist), so
     * this listener is currently dead code, wired ahead of need per
     * .claude/rules/auditing.md.
     */
    private function registerAuditQueueContext(): void
    {
        Event::listen(JobProcessing::class, function (): void {
            $this->app->make(CorrelationId::class)->set((string) Str::uuid());
            $this->app->make(AuditSource::class)->set('queue');
        });
    }

    /**
     * Blueprint::uniqueActive($column) — the unique-constraint-with-
     * soft-deletes fix. A naive unique(['col', 'deleted_at']) composite
     * does not work on MySQL or SQLite (neither enforces uniqueness
     * across rows where any indexed column is NULL, and neither supports
     * partial/filtered indexes), so this adds a STORED generated shadow
     * column instead: 0 for every active row (a real, collision-checked
     * value), the row's own id for a trashed row (guaranteed distinct).
     * CASE WHEN, not MySQL's IF(), for SQLite portability — this app's
     * test suite runs on SQLite (see phpunit.xml). Must run after id()/
     * softDeletes() in the same Schema::create()/table() call. See
     * .claude/rules/soft-deletes.md.
     */
    private function registerSchemaMacros(): void
    {
        Blueprint::macro('uniqueActive', function (string $column, ?string $indexName = null): Blueprint {
            /** @var Blueprint $this */
            $shadowColumn = $column.'_active_uid';

            $this->unsignedBigInteger($shadowColumn)
                ->storedAs('CASE WHEN `deleted_at` IS NULL THEN 0 ELSE `id` END');

            $this->unique([$column, $shadowColumn], $indexName);

            return $this;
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
