<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Support\Str;
use ReflectionException;
use ReflectionProperty;

/**
 * Two safe defaults that need no per-model thought (see
 * .claude/rules/auditing.md):
 *
 * - Globally excluded columns (config('audit.excluded_columns')) never
 *   appear in a diff at all — noise like updated_at, remember_token.
 * - Columns matching a redaction glob pattern (config('audit.redact_patterns'),
 *   e.g. "*password*", "*token*") are logged as changed but with their
 *   value replaced by a placeholder — a future `sin_number` column is
 *   protected the day its migration runs, without anyone remembering to
 *   configure it.
 *
 * A model may extend either list with an optional
 * `public static array $auditExclude` / `$auditRedact` — merged with,
 * never replacing, the global config.
 */
final class AuditRedactor
{
    public static function isExcluded(string $modelClass, string $column): bool
    {
        $excluded = [
            ...config('audit.excluded_columns', []),
            ...self::modelList($modelClass, 'auditExclude'),
        ];

        return in_array($column, $excluded, true);
    }

    public static function isRedacted(string $modelClass, string $column): bool
    {
        $patterns = [
            ...config('audit.redact_patterns', []),
            ...self::modelList($modelClass, 'auditRedact'),
        ];

        return Str::is($patterns, $column);
    }

    public static function redact(string $modelClass, string $column, mixed $value): mixed
    {
        return self::isRedacted($modelClass, $column)
            ? config('audit.redacted_placeholder', '[redacted]')
            : $value;
    }

    /**
     * @return array<int, string>
     */
    private static function modelList(string $modelClass, string $property): array
    {
        if (! property_exists($modelClass, $property)) {
            return [];
        }

        try {
            $reflection = new ReflectionProperty($modelClass, $property);
        } catch (ReflectionException) {
            return [];
        }

        if (! $reflection->isStatic()) {
            return [];
        }

        $value = $reflection->getValue();

        return is_array($value) ? $value : [];
    }
}
