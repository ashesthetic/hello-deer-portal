<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use function class_uses_recursive;

use Illuminate\Support\Facades\App;
use Modules\Core\Attributes\NotSoftDeleted;
use Modules\Core\Concerns\SoftDeletes;
use ReflectionClass;

/**
 * Resolves whether a model class complies with the universal soft-delete
 * rule — either it uses Modules\Core\Concerns\SoftDeletes (this app's
 * deleted_by-aware wrapper), or it carries a reasoned #[NotSoftDeleted]
 * opt-out. Checking for the bare Illuminate\Database\Eloquent\SoftDeletes
 * trait too is deliberate: during a retrofit, a model mid-migration to
 * Core's own trait shouldn't false-fail `softdelete:coverage`. See
 * .claude/rules/soft-deletes.md.
 */
final class SoftDeleteAttributeResolver
{
    /** @var array<class-string, SoftDeleteClassification> */
    private static array $cache = [];

    public static function classify(string $class): SoftDeleteClassification
    {
        return self::$cache[$class] ??= self::resolve($class);
    }

    private static function resolve(string $class): SoftDeleteClassification
    {
        if (! class_exists($class)) {
            return new SoftDeleteClassification(usesSoftDeletes: false, notSoftDeletedReason: null);
        }

        $notSoftDeleted = (new ReflectionClass($class))->getAttributes(NotSoftDeleted::class)[0] ?? null;

        if ($notSoftDeleted !== null) {
            /** @var NotSoftDeleted $instance */
            $instance = $notSoftDeleted->newInstance();

            return new SoftDeleteClassification(usesSoftDeletes: false, notSoftDeletedReason: $instance->reason);
        }

        $traits = class_uses_recursive($class);

        $usesSoftDeletes = isset($traits[SoftDeletes::class])
            || isset($traits[\Illuminate\Database\Eloquent\SoftDeletes::class]);

        return new SoftDeleteClassification(usesSoftDeletes: $usesSoftDeletes, notSoftDeletedReason: null);
    }

    /**
     * Test-only escape hatch — mirrors AuditAttributeResolver::clearCache().
     */
    public static function clearCache(): void
    {
        self::$cache = [];
    }
}
