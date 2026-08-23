<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Facades\File;
use ReflectionClass;

/**
 * modules/{Module}/src/Models/{Name}.php -> Modules\{Module}\Models\{Name},
 * app/Models/{Name}.php -> App\Models\{Name}. A glob is unavoidable here —
 * there's no model registry/classmap to consult — but the class-name
 * resolution itself stays pure string manipulation, mirroring
 * docs/adr/0002-module-autoloading.md's spirit rather than scanning the
 * filesystem for anything beyond the file list itself.
 *
 * Extracted from Modules\Core\Console\Commands\AuditCoverageCommand so
 * `audit:coverage` and `softdelete:coverage` share one source of truth for
 * "every model in the app" instead of two copies of the same glob drifting
 * apart.
 */
final class ModelDiscovery
{
    /**
     * @return array<int, class-string<EloquentModel>>
     */
    public static function classes(): array
    {
        $classes = [];

        foreach (File::glob(base_path('modules/*/src/Models/*.php')) as $path) {
            $normalized = str_replace('\\', '/', $path);

            if (! preg_match('#/modules/([^/]+)/src/Models/([^/]+)\.php$#', $normalized, $matches)) {
                continue;
            }

            $classes[] = "Modules\\{$matches[1]}\\Models\\{$matches[2]}";
        }

        foreach (File::glob(app_path('Models/*.php')) as $path) {
            $name = pathinfo($path, PATHINFO_FILENAME);
            $classes[] = "App\\Models\\{$name}";
        }

        return array_values(array_filter($classes, function (string $class): bool {
            if (! class_exists($class) || ! is_subclass_of($class, EloquentModel::class)) {
                return false;
            }

            return ! (new ReflectionClass($class))->isAbstract();
        }));
    }
}
