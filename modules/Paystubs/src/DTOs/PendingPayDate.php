<?php

declare(strict_types=1);

namespace Modules\Paystubs\DTOs;

use Carbon\CarbonImmutable;
use Modules\Paystubs\Enums\PayDateStatus;

/**
 * One row on the Generate page's pending-pay-dates list
 * (docs/payroll/phase-1-plan.md's Page 1).
 */
final class PendingPayDate
{
    public function __construct(
        public readonly CarbonImmutable $payDate,
        public readonly CarbonImmutable $periodStart,
        public readonly CarbonImmutable $periodEnd,
        public readonly int $taxYear,
        public readonly int $eligibleCount,
        public readonly int $generatedCount,
        public readonly PayDateStatus $status,
    ) {}
}
