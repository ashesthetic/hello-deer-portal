<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Local dev runs over HTTPS via Valet too (portal.hellodeer.test),
        // so this isn't just a production concern — force it whenever
        // we're not local, or whenever APP_URL itself says https://, so
        // generated links/assets/password-reset URLs never fall back to
        // http:// and trip mixed-content blocking.
        if (! $this->app->isLocal() || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
