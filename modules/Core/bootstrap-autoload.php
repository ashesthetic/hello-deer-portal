<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Module Class Autoloader
|--------------------------------------------------------------------------
|
| Composer's PSR-4 autoloading needs a static "namespace prefix -> base
| directory" mapping declared per entry in composer.json. Every module's
| src directory shares one dynamic namespace root (Modules\{Name}\...),
| so a single generic spl_autoload_register callback here does the same
| job PSR-4 would, without requiring a new
| composer.json entry (and a `composer dump-autoload`) every time a module
| is scaffolded. This file is wired into composer.json's "autoload.files"
| exactly once, during initial setup — see docs/adr/0002-module-autoloading.md.
| Nothing about adding a new module ever touches composer.json again.
|
*/

spl_autoload_register(static function (string $class): void {
    $prefix = 'Modules\\';

    if (! str_starts_with($class, $prefix)) {
        return;
    }

    $withoutPrefix = substr($class, strlen($prefix));
    $segments = explode('\\', $withoutPrefix);
    $moduleName = array_shift($segments);

    if ($moduleName === '' || $segments === []) {
        return;
    }

    // Database\Factories\* and Database\Seeders\* live under
    // modules/{Name}/database/{factories|seeders}/, siblings of src/ —
    // mirroring the root app's own App\ vs Database\Factories\ split —
    // rather than nested inside src/ like everything else.
    if (count($segments) >= 2 && $segments[0] === 'Database' && in_array($segments[1], ['Factories', 'Seeders'], true)) {
        $subdirectory = strtolower($segments[1]);
        $rest = array_slice($segments, 2);
        $relativePath = implode(DIRECTORY_SEPARATOR, $rest).'.php';
        $path = __DIR__.'/../'.$moduleName.'/database/'.$subdirectory.'/'.$relativePath;
    } else {
        // Modules\{Name}\{Rest...} -> modules/{Name}/src/{Rest...}.php
        $relativePath = implode(DIRECTORY_SEPARATOR, $segments).'.php';
        $path = __DIR__.'/../'.$moduleName.'/src/'.$relativePath;
    }

    if (is_file($path)) {
        require $path;
    }
});
