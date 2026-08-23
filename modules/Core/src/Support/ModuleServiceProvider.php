<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Modules\Core\Enums\Role;

/**
 * Every module's service provider extends this. It applies sensible,
 * centralized defaults — web middleware, auth, a route name/URL prefix,
 * namespaced views/translations, merged config, loaded migrations, and
 * policy registration — so an individual module provider stays a handful
 * of lines and its routes/web.php file stays a clean list of Route::
 * calls with no boilerplate of its own.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * The module's directory name under modules/, e.g. "Entry".
     */
    abstract protected function moduleName(): string;

    /**
     * @var array<class-string, class-string> Model::class => Policy::class
     */
    protected array $policies = [];

    /**
     * Bottom nav (mobile) / sidebar (desktop) entries this module
     * contributes — see Modules\Core\Support\Nav. Route names, not URLs,
     * so they still resolve correctly under the module's prefix. `ability`
     * is the Gate ability that must pass for the item to render — see
     * .claude/rules/authorization.md.
     *
     * @var array<int, array{label: string, route: string, ability: string, icon?: string}>
     */
    protected array $navItems = [];

    /**
     * The minimum role required for this module's whole route group, or
     * null for no floor (only the standard web+auth middleware applies).
     * Set this one line on a module's own ServiceProvider — e.g.
     * `protected ?Role $minimumRole = Role::Manager;` — to gate every
     * route in routes/web.php and routes/api.php without touching either
     * file. For a single specific ability on one route, use
     * ->middleware('can:ability') instead.
     */
    protected ?Role $minimumRole = null;

    public function boot(): void
    {
        $this->registerMigrations();
        $this->registerViews();
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerRoutes();
        $this->registerPolicies();
        $this->registerNav();
    }

    protected function modulePath(string $path = ''): string
    {
        $base = base_path('modules/'.$this->moduleName());

        return $path === '' ? $base : $base.'/'.ltrim($path, '/');
    }

    protected function moduleSlug(): string
    {
        return Str::kebab($this->moduleName());
    }

    protected function registerMigrations(): void
    {
        $path = $this->modulePath('database/migrations');

        if (is_dir($path)) {
            $this->loadMigrationsFrom($path);
        }
    }

    protected function registerViews(): void
    {
        $path = $this->modulePath('resources/views');

        if (is_dir($path)) {
            $this->loadViewsFrom($path, $this->moduleSlug());
        }
    }

    protected function registerTranslations(): void
    {
        $path = $this->modulePath('resources/lang');

        if (is_dir($path)) {
            $this->loadTranslationsFrom($path, $this->moduleSlug());
        }
    }

    protected function registerConfig(): void
    {
        $configFile = $this->modulePath('config/'.$this->moduleSlug().'.php');

        if (is_file($configFile)) {
            $this->mergeConfigFrom($configFile, $this->moduleSlug());
        }
    }

    /**
     * Wraps routes/web.php with web + auth middleware, a kebab-case URL
     * prefix, and a matching route-name prefix; routes/api.php (if
     * present) gets the api guard and an api/{module} prefix instead.
     * A module that needs different defaults overrides the *Middleware()/
     * *Prefix() hooks below rather than routeRoutes() itself.
     */
    protected function registerRoutes(): void
    {
        $web = $this->modulePath('routes/web.php');

        if (is_file($web)) {
            Route::middleware($this->webMiddleware())
                ->prefix($this->routePrefix())
                ->name($this->routeNamePrefix())
                ->group($web);
        }

        $api = $this->modulePath('routes/api.php');

        if (is_file($api)) {
            Route::middleware($this->apiMiddleware())
                ->prefix('api/'.$this->routePrefix())
                ->name($this->routeNamePrefix().'api.')
                ->group($api);
        }
    }

    /** @return array<int, string> */
    protected function webMiddleware(): array
    {
        $middleware = ['web', 'auth'];

        if ($this->minimumRole !== null) {
            $middleware[] = 'role.min:'.$this->minimumRole->value;
        }

        return $middleware;
    }

    /** @return array<int, string> */
    protected function apiMiddleware(): array
    {
        $middleware = ['api', 'auth:sanctum'];

        if ($this->minimumRole !== null) {
            $middleware[] = 'role.min:'.$this->minimumRole->value;
        }

        return $middleware;
    }

    protected function routePrefix(): string
    {
        return $this->moduleSlug();
    }

    protected function routeNamePrefix(): string
    {
        return $this->moduleSlug().'.';
    }

    protected function registerPolicies(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }

    protected function registerNav(): void
    {
        foreach ($this->navItems as $item) {
            Nav::register($item['label'], $item['route'], $item['ability'], $item['icon'] ?? '');
        }
    }
}
