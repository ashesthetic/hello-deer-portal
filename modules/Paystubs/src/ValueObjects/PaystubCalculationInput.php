<?php

declare(strict_types=1);

namespace Modules\Paystubs\ValueObjects;

/**
 * Everything Modules\Paystubs\Services\PayrollCalculator needs for one
 * employee's one pay period. Every ytd*PrevCents field is the running
 * total from the employee's own most recent *saved* paystub in the
 * same tax year (zero for their first period) — the calculator never
 * queries for this itself, per the brief's "YTD is an input, not
 * something the calculator looks up."
 */
final class PaystubCalculationInput
{
    public function __construct(
        public readonly int $grossPayCents,
        public readonly int $periodNumber,
        public readonly PayrollRateTable $rateTable,
        public readonly int $ytdGrossPrevCents = 0,
        public readonly int $ytdCpp1PrevCents = 0,
        public readonly int $ytdCpp2PrevCents = 0,
        public readonly int $ytdEiPrevCents = 0,
        public readonly int $ytdFederalTaxPrevCents = 0,
        public readonly int $ytdProvincialTaxPrevCents = 0,
    ) {}
}
