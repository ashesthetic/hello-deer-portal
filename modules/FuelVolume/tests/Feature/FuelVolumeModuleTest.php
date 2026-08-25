<?php

declare(strict_types=1);
use Modules\Core\ModuleManager;

test('fuel-volume module is enabled and discovered', function (): void {
    $names = collect(app(ModuleManager::class)->all())->pluck('name');

    expect($names)->toContain('FuelVolume');
});
