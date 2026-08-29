<?php

declare(strict_types=1);

namespace Modules\Paystubs\ValueObjects;

/**
 * Immutable output of one PayrollCalculator::calculate() call.
 * totalDeductionsCents/netPayCents are computed accessors, never
 * independently stored — the same "a computed total is an accessor,
 * not a column" rule .claude/rules/money.md applies to any persisted
 * model applies here too, one level earlier: since these two figures
 * are pure sums/differences of the other properties on this same
 * result, there is no way for them to disagree with the components
 * they're built from. See reconciles() for the assertion the brief
 * asks for regardless.
 */
final class PaystubCalculationResult
{
    public function __construct(
        public readonly int $grossPayCents,
        public readonly int $cpp1Cents,
        public readonly int $cpp2Cents,
        public readonly int $eiCents,
        public readonly int $federalTaxCents,
        public readonly int $provincialTaxCents,
        public readonly int $ytdGrossCents,
        public readonly int $ytdCpp1Cents,
        public readonly int $ytdCpp2Cents,
        public readonly int $ytdEiCents,
        public readonly int $ytdFederalTaxCents,
        public readonly int $ytdProvincialTaxCents,
        public readonly int $annualizedIncomeCents,
        public readonly int $periodNumber,
    ) {}

    public function totalDeductionsCents(): int
    {
        return $this->cpp1Cents + $this->cpp2Cents + $this->eiCents
            + $this->federalTaxCents + $this->provincialTaxCents;
    }

    public function netPayCents(): int
    {
        return $this->grossPayCents - $this->totalDeductionsCents();
    }

    /**
     * True iff net == gross - sum(deductions), exactly, in cents.
     * Structurally this can never be false given how the two accessors
     * above are defined — this method exists so PayrollCalculator can
     * still assert it explicitly and fail loudly (per the brief) if a
     * future edit to this class ever breaks that by turning one of
     * these into an independently-stored field.
     */
    public function reconciles(): bool
    {
        return $this->netPayCents() === $this->grossPayCents - $this->totalDeductionsCents();
    }
}
