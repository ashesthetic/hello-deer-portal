<?php

declare(strict_types=1);

namespace Modules\Paystubs\DTOs;

use Carbon\CarbonImmutable;

final class PaystubGenerationPreview
{
    /**
     * @param  list<PaystubPreviewLine>  $lines
     * @param  list<PaystubExclusion>  $exclusions
     */
    public function __construct(
        public readonly CarbonImmutable $payDate,
        public readonly CarbonImmutable $periodStart,
        public readonly CarbonImmutable $periodEnd,
        public readonly int $taxYear,
        public readonly int $periodNumber,
        public readonly array $lines,
        public readonly array $exclusions,
    ) {}

    public function totalGrossCents(): int
    {
        return array_sum(array_map(fn (PaystubPreviewLine $line): int => $line->result->grossPayCents, $this->lines));
    }

    public function totalDeductionsCents(): int
    {
        return array_sum(array_map(fn (PaystubPreviewLine $line): int => $line->result->totalDeductionsCents(), $this->lines));
    }

    public function totalNetPayCents(): int
    {
        return array_sum(array_map(fn (PaystubPreviewLine $line): int => $line->result->netPayCents(), $this->lines));
    }
}
