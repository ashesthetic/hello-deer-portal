<?php

declare(strict_types=1);

namespace Modules\Paystubs\DTOs;

use Modules\Paystubs\Enums\ExclusionReason;

final class PaystubExclusion
{
    public function __construct(
        public readonly int $userId,
        public readonly string $displayName,
        public readonly ExclusionReason $reason,
    ) {}
}
