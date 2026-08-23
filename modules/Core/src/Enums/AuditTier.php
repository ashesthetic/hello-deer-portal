<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

/**
 * How a model's changes are audited — declared on the class via
 * #[Modules\Core\Attributes\Audited(AuditTier::...)]. A model with no
 * attribute at all is still audited (Operational, the safe default) but
 * is flagged UNCLASSIFIED by `audit:coverage` until someone is explicit.
 * See .claude/rules/auditing.md.
 */
enum AuditTier: string
{
    case Financial = 'financial';
    case Operational = 'operational';
    case Reference = 'reference';

    public function label(): string
    {
        return match ($this) {
            self::Financial => 'Financial',
            self::Operational => 'Operational',
            self::Reference => 'Reference',
        };
    }

    /**
     * Reference-tier rows log the event and actor only — no field-level
     * diff — to keep lookup/config-table churn from drowning out the
     * audit trail that actually matters.
     */
    public function capturesFieldDiffs(): bool
    {
        return $this !== self::Reference;
    }

    /**
     * Only Financial-tier writes get the same-transaction guarantee — if
     * the model write rolls back, so does the audit row. Operational and
     * Reference writes happen synchronously wherever the Eloquent event
     * fires, no extra machinery.
     */
    public function isTransactional(): bool
    {
        return $this === self::Financial;
    }

    /**
     * Months of retention before a scheduled purge removes the row, or
     * null if it's never purged.
     */
    public function retentionMonths(): ?int
    {
        return $this === self::Reference ? 12 : null;
    }
}
