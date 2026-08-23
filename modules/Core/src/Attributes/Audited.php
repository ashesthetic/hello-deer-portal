<?php

declare(strict_types=1);

namespace Modules\Core\Attributes;

use Attribute;
use Modules\Core\Enums\AuditTier;

/**
 * Declares a model's audit tier — the only per-model action the automatic
 * auditing system asks for:
 *
 *     #[Audited(AuditTier::Financial)]
 *     final class Invoice extends Model {}
 *
 * A model with no #[Audited]/#[NotAudited] attribute at all is still
 * audited (AuditTier::Operational, the safe default) — this attribute
 * exists to make the choice explicit and visible on the class, not to be
 * the thing that turns auditing on. `php artisan audit:coverage --check`
 * fails the build until every model carries one or the other. See
 * .claude/rules/auditing.md.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class Audited
{
    public function __construct(public readonly AuditTier $tier) {}
}
