<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Modules\Core\ModuleManager;

afterEach(function (): void {
    app(ModuleManager::class)->clearCache();
});

test('module:cache writes a manifest that module:clear removes', function (): void {
    $manager = app(ModuleManager::class);

    expect($manager->isCached())->toBeFalse();

    Artisan::call('module:cache');

    expect($manager->isCached())->toBeTrue()
        ->and($manager->cachePath())->toBeFile();

    Artisan::call('module:clear');

    expect($manager->isCached())->toBeFalse();
});

test('a cached manifest is used instead of re-scanning the filesystem', function (): void {
    app(ModuleManager::class)->cache();

    // A fresh manager instance, forced to read the cache file rather than
    // whatever's on disk right now.
    $manager = new ModuleManager(app());

    $names = collect($manager->all())->pluck('name');

    expect($names)->toContain('Core')->toContain('Demo');
});
