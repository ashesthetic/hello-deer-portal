<?php

declare(strict_types=1);

namespace Modules\Paystubs\ValueObjects;

/**
 * One marginal-rate bracket in a federal or Alberta tax table — the
 * standard CRA T4127 "Option 1" shape: tax = rate*income - K. thresholdCents
 * is the upper bound of income this bracket applies to; null means the
 * top (unbounded) bracket. Rate is expressed as an integer scaled by
 * PayrollRateTable::RATE_SCALE (parts-per-million), never a float — see
 * Modules\Paystubs\Services\PayrollCalculator for why.
 */
final class TaxBracket
{
    public function __construct(
        public readonly ?int $thresholdCents,
        public readonly int $ratePerMillion,
        public readonly int $kCents,
    ) {}

    public function isTopBracket(): bool
    {
        return $this->thresholdCents === null;
    }

    public function applies(int $incomeCents): bool
    {
        return $this->isTopBracket() || $incomeCents <= $this->thresholdCents;
    }
}
