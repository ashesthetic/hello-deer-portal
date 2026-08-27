<?php

declare(strict_types=1);
use Modules\Core\ModuleManager;

test('work-hours module is enabled and discovered', function (): void {
    $names = collect(app(ModuleManager::class)->all())->pluck('name');

    expect($names)->toContain('WorkHours');
});
