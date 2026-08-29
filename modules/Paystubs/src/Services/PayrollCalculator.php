<?php

declare(strict_types=1);

namespace Modules\Paystubs\Services;

use Modules\Core\Services\Service;
use Modules\Paystubs\Exceptions\ImplausibleTaxRateException;
use Modules\Paystubs\Exceptions\PayrollReconciliationException;
use Modules\Paystubs\Support\Rounding;
use Modules\Paystubs\ValueObjects\PayPeriod;
use Modules\Paystubs\ValueObjects\PayrollRateTable;
use Modules\Paystubs\ValueObjects\PaystubCalculationInput;
use Modules\Paystubs\ValueObjects\PaystubCalculationResult;
use Modules\Paystubs\ValueObjects\TaxBracket;

/**
 * Ports hello-deer-apps/payroll/lib/t4127.js's calculatePayroll()
 * line-for-line, in integer cents throughout — no floats anywhere,
 * including intermediates, per the Phase 3 brief. Pure and
 * deterministic: no database access, no config lookup, no "current
 * year" — every rate comes from the PayrollRateTable passed in, every
 * YTD figure comes from the PaystubCalculationInput passed in.
 *
 * Rounds at every step Source B does, not once at the end — your
 * Phase 3 ruling: the acceptance requirement ("golden fixtures must
 * reproduce to the cent") only holds if this matches Source B's actual
 * rounding behaviour, not the brief's generic round-once guidance.
 * Every call to Rounding::halfUp() below is commented with the exact
 * original line in lib/t4127.js it reproduces. A few of the source's
 * own round2() calls are on operands that are already exact integer
 * cents by construction here (summing two already-rounded cent values,
 * or multiplying by the integer PERIODS_PER_YEAR) — those are noted as
 * "exact, no rounding needed" rather than faked with a no-op call, but
 * every call that operates on a genuine fraction is preserved.
 *
 * Rounding::halfUp() implements exact rational round-half-up (ties
 * round toward positive infinity), matching JS `Math.round()` — since
 * this class works in exact integers throughout, it never needs
 * round2()'s `+ Number.EPSILON` float-representation fudge; there is
 * no floating-point representation error here to correct for.
 */
final class PayrollCalculator extends Service
{
    public function calculate(PaystubCalculationInput $input): PaystubCalculationResult
    {
        $rates = $input->rateTable;
        $gross = $input->grossPayCents;
        $periodNumber = max(1, $input->periodNumber);

        // 1. CPP1 & EI (t4127.js:80-85) — the one round2() per deduction
        // wraps the whole min(...) expression, not the multiplication
        // and the cap separately.
        $cpp1 = Rounding::halfUp(
            min(
                max(0, $gross - $rates->cpp1BasicExemptionPerPeriodCents) * $rates->cpp1RatePerMillion,
                max(0, $rates->cpp1MaxContributionCents - $input->ytdCpp1PrevCents) * PayrollRateTable::RATE_SCALE,
            ),
            PayrollRateTable::RATE_SCALE,
        );

        $ei = Rounding::halfUp(
            min(
                $gross * $rates->eiRatePerMillion,
                max(0, $rates->eiMaxPremiumCents - $input->ytdEiPrevCents) * PayrollRateTable::RATE_SCALE,
            ),
            PayrollRateTable::RATE_SCALE,
        );

        // 2. CPP Enhancement Factor F5A (t4127.js:87-89) — cpp1 * (enhanced/total),
        // and enhanced/total already share the RATE_SCALE denominator so it cancels.
        $f5a = Rounding::halfUp($cpp1 * $rates->cpp1EnhancedRatePerMillion, $rates->cpp1RatePerMillion);

        // 3. Annualize (t4127.js:93-94). Both YTD-gross and A are exact
        // integer arithmetic here (sum/product of already-integer
        // cents) — no rounding needed, unlike the JS float version.
        $ytdGrossCurrent = $input->ytdGrossPrevCents + $gross;
        $annualizedIncome = ($gross - $f5a) * PayPeriod::PERIODS_PER_YEAR;

        // 4. Tax credit inputs at the CPP1 base rate (t4127.js:96-98).
        $annualBaseCppRounded = Rounding::halfUp(
            PayPeriod::PERIODS_PER_YEAR * $cpp1 * $rates->cpp1BaseRatePerMillion,
            $rates->cpp1RatePerMillion,
        );
        $annualBaseCpp = min($rates->cpp1MaxBaseCreditCents, $annualBaseCppRounded);
        // PP*ei is already an exact integer (both integers) — no rounding needed.
        $annualEi = min($rates->eiMaxPremiumCents, PayPeriod::PERIODS_PER_YEAR * $ei);

        // 5. Federal tax (t4127.js:100-106).
        $tFed = self::applyBrackets($rates->federalBrackets, $annualizedIncome);
        $k1Fed = Rounding::halfUp(
            self::federalBpaf($rates, $annualizedIncome) * $rates->federalCreditRatePerMillion,
            PayrollRateTable::RATE_SCALE,
        );
        $k2Fed = Rounding::halfUp(
            ($annualBaseCpp + $annualEi) * $rates->federalCreditRatePerMillion,
            PayrollRateTable::RATE_SCALE,
        );
        $k4Fed = Rounding::halfUp(
            min($annualizedIncome, $rates->federalCeaCents) * $rates->federalCreditRatePerMillion,
            PayrollRateTable::RATE_SCALE,
        );
        // Exact integer subtraction — every term above is already integer cents.
        $fedAnnual = max(0, $tFed - $k1Fed - $k2Fed - $k4Fed);
        $federalTax = Rounding::halfUp($fedAnnual, PayPeriod::PERIODS_PER_YEAR);

        // 6. Alberta tax (t4127.js:108-118).
        $tProv = self::applyBrackets($rates->albertaBrackets, $annualizedIncome);
        $k1p = Rounding::halfUp(
            $rates->albertaBpaCents * $rates->albertaCreditRatePerMillion,
            PayrollRateTable::RATE_SCALE,
        );
        $k2p = Rounding::halfUp(
            ($annualBaseCpp + $annualEi) * $rates->albertaCreditRatePerMillion,
            PayrollRateTable::RATE_SCALE,
        );
        $k5p = max(0, Rounding::halfUp(
            ($k1p + $k2p - $rates->albertaK5pThresholdCents) * 250_000, // 0.25, per-million
            PayrollRateTable::RATE_SCALE,
        ));
        $provAnnual = max(0, $tProv - $k1p - $k2p - $k5p);
        $provincialTax = Rounding::halfUp($provAnnual, PayPeriod::PERIODS_PER_YEAR);

        // 7. CPP2 (t4127.js:120-126) — computed last, via a prorated
        // annual target rather than a simple "remaining room" cap; see
        // docs/payroll/legacy-findings.md §3 step 8 for the mechanism.
        $cpp2 = 0;
        if ($annualizedIncome > $rates->cpp2LowerThresholdCents) {
            $cpp2Base = min($rates->cpp2UpperThresholdCents, $annualizedIncome) - $rates->cpp2LowerThresholdCents;

            // One round2() wraps min(MAX, base*RATE) * (periodNumber/PP)
            // as a single expression in the source — reproduced as one
            // rational rounding here too, not two.
            $cappedNumerator = min(
                $cpp2Base * $rates->cpp2RatePerMillion,
                $rates->cpp2MaxContributionCents * PayrollRateTable::RATE_SCALE,
            ) * $periodNumber;
            $cappedDenominator = PayrollRateTable::RATE_SCALE * PayPeriod::PERIODS_PER_YEAR;

            $ytdCpp2Target = Rounding::halfUp($cappedNumerator, $cappedDenominator);
            $cpp2 = max(0, $ytdCpp2Target - $input->ytdCpp2PrevCents);
        }

        $result = new PaystubCalculationResult(
            grossPayCents: $gross,
            cpp1Cents: $cpp1,
            cpp2Cents: $cpp2,
            eiCents: $ei,
            federalTaxCents: $federalTax,
            provincialTaxCents: $provincialTax,
            ytdGrossCents: $ytdGrossCurrent,
            ytdCpp1Cents: $input->ytdCpp1PrevCents + $cpp1,
            ytdCpp2Cents: $input->ytdCpp2PrevCents + $cpp2,
            ytdEiCents: $input->ytdEiPrevCents + $ei,
            ytdFederalTaxCents: $input->ytdFederalTaxPrevCents + $federalTax,
            ytdProvincialTaxCents: $input->ytdProvincialTaxPrevCents + $provincialTax,
            annualizedIncomeCents: $annualizedIncome,
            periodNumber: $periodNumber,
        );

        if (! $result->reconciles()) {
            throw new PayrollReconciliationException(
                'net != gross - sum(deductions) for the paystub just calculated — this must never happen.'
            );
        }

        return $result;
    }

    /**
     * t4127.js:58-62 (applyBrackets). The one round2() wraps rate*income-K
     * as a single expression — reproduced as one rational rounding
     * here, not a separate rounding of the product before subtracting K.
     *
     * @param  list<TaxBracket>  $brackets
     */
    private static function applyBrackets(array $brackets, int $incomeCents): int
    {
        if ($incomeCents <= 0) {
            return 0;
        }

        $bracket = self::selectBracket($brackets, $incomeCents);

        if ($bracket->ratePerMillion >= PayrollRateTable::RATE_SCALE) {
            throw new ImplausibleTaxRateException(
                "Tax bracket rate {$bracket->ratePerMillion}/".PayrollRateTable::RATE_SCALE.
                " (>= 100%) would apply to annualized income of {$incomeCents} cents — refusing to ".
                'compute a real paystub against this bracket. See docs/payroll/legacy-findings.md §3 '.
                '("confirmed live bug") — this rate table entry needs a corrected, cited rate before '.
                'any real employee\'s income can land here.'
            );
        }

        $numerator = ($bracket->ratePerMillion * $incomeCents) - ($bracket->kCents * PayrollRateTable::RATE_SCALE);

        return Rounding::halfUp($numerator, PayrollRateTable::RATE_SCALE);
    }

    /** @param  list<TaxBracket>  $brackets */
    private static function selectBracket(array $brackets, int $incomeCents): TaxBracket
    {
        foreach ($brackets as $bracket) {
            if ($bracket->applies($incomeCents)) {
                return $bracket;
            }
        }

        // Unreachable given every bracket list's last entry has a null
        // (unbounded) threshold — kept as a defensive fallback only.
        return $brackets[array_key_last($brackets)];
    }

    /**
     * t4127.js:51-56 (getBPAF) — the federal Basic Personal Amount
     * Factor, income-tested (unlike Alberta's flat BPA). The linear
     * branch's round2() wraps the whole subtraction
     * `full - (income-low)*(numerator/denominator)`; since `full` is
     * already an exact integer number of cents, round(full - x) ==
     * full - round(x) for round-half-up, so rounding just the
     * fractional slope term and subtracting it from the (already
     * exact) full amount reproduces the same single rounding point.
     */
    private static function federalBpaf(PayrollRateTable $rates, int $annualizedIncomeCents): int
    {
        if ($annualizedIncomeCents <= $rates->federalBpafThresholdLowCents) {
            return $rates->federalBpafFullCents;
        }

        if ($annualizedIncomeCents >= $rates->federalBpafThresholdHighCents) {
            return $rates->federalBpafMinimumCents;
        }

        $slope = Rounding::halfUp(
            ($annualizedIncomeCents - $rates->federalBpafThresholdLowCents) * $rates->federalBpafSlopeNumerator,
            $rates->federalBpafSlopeDenominator,
        );

        return $rates->federalBpafFullCents - $slope;
    }
}
