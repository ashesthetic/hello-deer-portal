<?php

declare(strict_types=1);
use Modules\Core\ModuleManager;

test('employee module is enabled and discovered', function (): void {
    $names = collect(app(ModuleManager::class)->all())->pluck('name');

    expect($names)->toContain('Employee');
});
