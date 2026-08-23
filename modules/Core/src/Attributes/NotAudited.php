<?php

declare(strict_types=1);

namespace Modules\Core\Attributes;

use Attribute;
use InvalidArgumentException;

/**
 * Opts a model out of automatic auditing entirely — a deliberate,
 * reviewable exception, never a silent one: the reason is required and
 * shows up right on the class.
 *
 *     #[NotAudited('Derived cache table, rebuilt nightly from Invoice — auditing it would be noise.')]
 *     final class InvoiceSummaryCache extends Model {}
 *
 * Reach for #[Audited(AuditTier::Reference)] instead when a model should
 * still leave a minimal trail (event + actor, no diffs) — NotAudited is
 * for the rare case where even that is meaningless. See
 * .claude/rules/auditing.md.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class NotAudited
{
    public function __construct(public readonly string $reason)
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('NotAudited requires a non-empty reason.');
        }
    }
}
