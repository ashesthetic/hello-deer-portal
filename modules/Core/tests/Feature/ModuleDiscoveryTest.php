<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Modules\Core\ModuleManager;
use Modules\Throwaway\Providers\ThrowawayServiceProvider;

afterEach(function (): void {
    File::deleteDirectory(base_path('modules/Throwaway'));
});

test('a newly generated module is discovered by ModuleManager', function (): void {
    Artisan::call('module:make', ['name' => 'Throwaway']);

    expect(base_path('modules/Throwaway/module.json'))->toBeFile();

    // A fresh instance, not the app's memoized singleton — the singleton
    // already scanned (and cached in memory) during this test's own app
    // boot, before Throwaway existed on disk. Exactly the same fresh
    // scan a new request would get.
    $names = collect((new ModuleManager(app()))->all())->pluck('name');

    expect($names)->toContain('Throwaway');
});

test('a newly generated module\'s routes resolve once its provider is registered', function (): void {
    Artisan::call('module:make', ['name' => 'Throwaway']);

    File::put(
        base_path('modules/Throwaway/routes/web.php'),
        "<?php\n\nuse Illuminate\Support\Facades\Route;\n\nRoute::get('/', fn () => 'ok')->name('index');\n"
    );

    // register()+boot() directly, rather than relying on
    // Application::register()'s auto-boot — the test app is already
    // booted by this point, and Application::boot() is a no-op once
    // isBooted() is true, so it won't pick up a provider registered
    // after the fact on its own. Exactly what a real request gets for
    // free, since ModuleManager::registerProviders() always runs during
    // the normal register phase, before boot.
    $provider = new ThrowawayServiceProvider(app());
    $provider->register();
    $provider->boot();

    // Not route('throwaway.index') here — Laravel only refreshes its
    // route name-lookup table on first dispatch, so a name registered
    // this late in the request isn't resolvable by name until *after*
    // a request has been routed once. The URI itself (prefix + '/') is
    // deterministic from the module's own naming convention, so this is
    // still exactly proving "a newly generated module's routes resolve."
    $this->actingAs(User::factory()->create())
        ->get('/throwaway')
        ->assertOk()
        ->assertSee('ok');
});
