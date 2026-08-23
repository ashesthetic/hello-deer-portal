<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Modules\Core\Attributes\Audited;
use Modules\Core\Attributes\NotAudited;
use Modules\Core\Enums\AuditTier;
use ReflectionClass;

/**
 * Resolves a model class's audit classification from its #[Audited]/
 * #[NotAudited] attribute, caching per class per process (reflection
 * isn't free, and this runs on every Eloquent event). A class with
 * neither attribute is classified AuditTier::Operational but flagged
 * !isExplicit — that's what `audit:coverage` reports as UNCLASSIFIED.
 */
final class AuditAttributeResolver
{
    /** @var array<class-string, AuditClassification> */
    private static array $cache = [];

    public static function classify(string $class): AuditClassification
    {
        return self::$cache[$class] ??= self::resolve($class);
    }

    private static function resolve(string $class): AuditClassification
    {
        if (! class_exists($class)) {
            return new AuditClassification(tier: AuditTier::Operational, notAuditedReason: null, isExplicit: false);
        }

        $reflection = new ReflectionClass($class);

        $notAudited = $reflection->getAttributes(NotAudited::class)[0] ?? null;

        if ($notAudited !== null) {
            /** @var NotAudited $instance */
            $instance = $notAudited->newInstance();

            return new AuditClassification(tier: null, notAuditedReason: $instance->reason, isExplicit: true);
        }

        $audited = $reflection->getAttributes(Audited::class)[0] ?? null;

        if ($audited !== null) {
            /** @var Audited $instance */
            $instance = $audited->newInstance();

            return new AuditClassification(tier: $instance->tier, notAuditedReason: null, isExplicit: true);
        }

        return new AuditClassification(tier: AuditTier::Operational, notAuditedReason: null, isExplicit: false);
    }

    /**
     * Test-only escape hatch — mirrors Nav::reset()'s reason for
     * existing: Pest rebuilds the Application per test, but this cache
     * is a plain static, not container state, so nothing else clears it.
     */
    public static function clearCache(): void
    {
        self::$cache = [];
    }
}
