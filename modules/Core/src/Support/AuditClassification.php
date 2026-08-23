<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Modules\Core\Enums\AuditTier;

/**
 * The result of resolving a model class's #[Audited]/#[NotAudited]
 * attribute — see AuditAttributeResolver::classify().
 */
final readonly class AuditClassification
{
    public function __construct(
        public ?AuditTier $tier,
        public ?string $notAuditedReason,
        public bool $isExplicit,
    ) {}

    public function isAudited(): bool
    {
        return $this->tier !== null;
    }
}
