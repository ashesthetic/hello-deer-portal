<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Support\Facades\File;
use Modules\Core\ModuleManager;

/**
 * Flips the "enabled" flag in a module's module.json on disk — shared by
 * module:enable and module:disable so the file-writing/validation logic
 * lives in one place. Pure logic, no console output: the calling Command
 * (which has legitimate access to its own protected $components helper)
 * turns the result into output.
 */
final class ModuleManifest
{
    /**
     * @return array{success: bool, message: string, cacheRefreshed: bool}
     */
    public static function toggle(ModuleManager $manager, string $name, bool $enabled): array
    {
        if ($name === 'Core') {
            return ['success' => false, 'message' => 'Core cannot be disabled — every module depends on it.', 'cacheRefreshed' => false];
        }

        $manifestPath = base_path("modules/{$name}/module.json");

        if (! File::exists($manifestPath)) {
            return ['success' => false, 'message' => "No module named [{$name}] (expected modules/{$name}/module.json).", 'cacheRefreshed' => false];
        }

        /** @var array<string, mixed> $manifest */
        $manifest = json_decode(File::get($manifestPath), associative: true);
        $manifest['enabled'] = $enabled;

        File::put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");

        $cacheRefreshed = false;

        if ($manager->isCached()) {
            $manager->cache();
            $cacheRefreshed = true;
        }

        return [
            'success' => true,
            'message' => sprintf('Module [%s] %s.', $name, $enabled ? 'enabled' : 'disabled'),
            'cacheRefreshed' => $cacheRefreshed,
        ];
    }
}
