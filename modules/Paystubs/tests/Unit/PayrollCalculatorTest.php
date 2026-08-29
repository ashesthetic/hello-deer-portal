<?php

declare(strict_types=1);

use Modules\Paystubs\Exceptions\ImplausibleTaxRateException;
use Modules\Paystubs\Services\PayrollCalculator;
use Modules\Paystubs\ValueObjects\PayrollRateTable;
use Modules\Paystubs\ValueObjects\PaystubCalculationInput;
use Modules\Paystubs\ValueObjects\TaxBracket;

/**
 * Every case here reproduces a case from
 * docs/payroll/fixtures/boundary-conditions.md exactly — those figures
 * were produced by running Source B's own lib/t4127.js directly
 * (2026-08-27), not derived from this port, so this is an independent
 * check that the port's arithmetic matches the authoritative source at
 * the boundaries no real fixture row reaches. Dollar figures from that
 * file are converted to cents (*100) below.
 */
beforeEach(function (): void {
    $this->calculator = new PayrollCalculator;
    $this->rates = PayrollRateTable::fromSourceB2026Constants();
});

test('boundary case 1: CPP1 caps to exactly the remaining YTD room', function (): void {
    $result = $this->calculator->calculate(new PaystubCalculationInput(
        grossPayCents: 500_000,
        periodNumber: 20,
        rateTable: $this->rates,
        ytdGrossPrevCents: 7_000_000,
        ytdCpp1PrevCents: 420_000,
    ));

    expect($result->cpp1Cents)->toBe(3_045)
        ->and($result->cpp2Cents)->toBe(34_667)
        ->and($result->eiCents)->toBe(8_150)
        ->and($result->federalTaxCents)->toBe(75_714)
        ->and($result->provincialTaxCents)->toBe(36_682)
        ->and($result->totalDeductionsCents())->toBe(158_258)
        ->and($result->netPayCents())->toBe(341_742)
        ->and($result->ytdGrossCents)->toBe(7_500_000)
        ->and($result->ytdCpp1Cents)->toBe(423_045)
        ->and($result->annualizedIncomeCents)->toBe(11_987_712);
});

test('boundary case 2: EI caps to exactly the remaining YTD room', function (): void {
    $result = $this->calculator->calculate(new PaystubCalculationInput(
        grossPayCents: 500_000,
        periodNumber: 20,
        rateTable: $this->rates,
        ytdGrossPrevCents: 7_000_000,
        ytdEiPrevCents: 110_000,
    ));

    expect($result->cpp1Cents)->toBe(28_882)
        ->and($result->cpp2Cents)->toBe(34_667)
        ->and($result->eiCents)->toBe(2_307)
        ->and($result->federalTaxCents)->toBe(73_219)
        ->and($result->provincialTaxCents)->toBe(35_467)
        ->and($result->totalDeductionsCents())->toBe(174_542)
        ->and($result->netPayCents())->toBe(325_458)
        ->and($result->ytdEiCents)->toBe(112_307)
        ->and($result->annualizedIncomeCents)->toBe(11_883_504);
});

test('boundary case 3: CPP2 charges a small amount as soon as annualized income crosses the lower threshold', function (): void {
    $result = $this->calculator->calculate(new PaystubCalculationInput(
        grossPayCents: 320_000,
        periodNumber: 1,
        rateTable: $this->rates,
    ));

    expect($result->cpp1Cents)->toBe(18_172)
        ->and($result->cpp2Cents)->toBe(245)
        ->and($result->eiCents)->toBe(5_216)
        ->and($result->federalTaxCents)->toBe(35_943)
        ->and($result->provincialTaxCents)->toBe(17_457)
        ->and($result->totalDeductionsCents())->toBe(77_033)
        ->and($result->netPayCents())->toBe(242_967)
        ->and($result->annualizedIncomeCents)->toBe(7_606_704);
});

test('boundary case 4: CPP2 mid-year, above the upper threshold, prorated to exactly half the annual max at period 12 of 24', function (): void {
    $result = $this->calculator->calculate(new PaystubCalculationInput(
        grossPayCents: 360_000,
        periodNumber: 12,
        rateTable: $this->rates,
        ytdGrossPrevCents: 3_960_000,
        ytdCpp2PrevCents: 15_000,
    ));

    expect($result->cpp1Cents)->toBe(20_552)
        ->and($result->cpp2Cents)->toBe(5_800)
        ->and($result->eiCents)->toBe(5_868)
        ->and($result->federalTaxCents)->toBe(44_061)
        ->and($result->provincialTaxCents)->toBe(21_417)
        ->and($result->totalDeductionsCents())->toBe(97_698)
        ->and($result->netPayCents())->toBe(262_302)
        ->and($result->ytdCpp2Cents)->toBe(20_800) // exactly half the $416.00 annual max
        ->and($result->annualizedIncomeCents)->toBe(8_557_104);
});

test('boundary case 5: the confirmed Alberta bracket bug throws instead of computing a broken tax', function (): void {
    $this->calculator->calculate(new PaystubCalculationInput(
        grossPayCents: 700_000,
        periodNumber: 1,
        rateTable: $this->rates,
    ));
})->throws(ImplausibleTaxRateException::class);

test('a bracket rate exactly at 100% also trips the guard', function (): void {
    $base = PayrollRateTable::fromSourceB2026Constants();

    $rates = new PayrollRateTable(
        taxYear: $base->taxYear,
        sourceCitation: 'test fixture — one Alberta bracket forced to exactly 100%',
        cpp1RatePerMillion: $base->cpp1RatePerMillion,
        cpp1EnhancedRatePerMillion: $base->cpp1EnhancedRatePerMillion,
        cpp1BaseRatePerMillion: $base->cpp1BaseRatePerMillion,
        cpp1MaxContributionCents: $base->cpp1MaxContributionCents,
        cpp1MaxBaseCreditCents: $base->cpp1MaxBaseCreditCents,
        cpp1BasicExemptionPerPeriodCents: $base->cpp1BasicExemptionPerPeriodCents,
        cpp2RatePerMillion: $base->cpp2RatePerMillion,
        cpp2LowerThresholdCents: $base->cpp2LowerThresholdCents,
        cpp2UpperThresholdCents: $base->cpp2UpperThresholdCents,
        cpp2MaxContributionCents: $base->cpp2MaxContributionCents,
        eiRatePerMillion: $base->eiRatePerMillion,
        eiMaxPremiumCents: $base->eiMaxPremiumCents,
        federalCreditRatePerMillion: $base->federalCreditRatePerMillion,
        albertaCreditRatePerMillion: $base->albertaCreditRatePerMillion,
        albertaBpaCents: $base->albertaBpaCents,
        federalCeaCents: $base->federalCeaCents,
        federalBpafFullCents: $base->federalBpafFullCents,
        federalBpafMinimumCents: $base->federalBpafMinimumCents,
        federalBpafThresholdLowCents: $base->federalBpafThresholdLowCents,
        federalBpafThresholdHighCents: $base->federalBpafThresholdHighCents,
        federalBpafSlopeNumerator: $base->federalBpafSlopeNumerator,
        federalBpafSlopeDenominator: $base->federalBpafSlopeDenominator,
        albertaK5pThresholdCents: $base->albertaK5pThresholdCents,
        federalBrackets: $base->federalBrackets,
        albertaBrackets: [
            new TaxBracket(null, 1_000_000, 0),
        ],
    );

    $this->calculator->calculate(new PaystubCalculationInput(
        grossPayCents: 100_000,
        periodNumber: 1,
        rateTable: $rates,
    ));
})->throws(ImplausibleTaxRateException::class);

test('net always equals gross minus the sum of every deduction, exactly', function (): void {
    $result = $this->calculator->calculate(new PaystubCalculationInput(
        grossPayCents: 148_875, // $1,488.75, Employee A period 1
        periodNumber: 1,
        rateTable: $this->rates,
    ));

    expect($result->reconciles())->toBeTrue()
        ->and($result->netPayCents())
        ->toBe($result->grossPayCents - $result->totalDeductionsCents());
});

test('zero gross pay produces zero deductions and reconciles', function (): void {
    $result = $this->calculator->calculate(new PaystubCalculationInput(
        grossPayCents: 0,
        periodNumber: 1,
        rateTable: $this->rates,
    ));

    expect($result->cpp1Cents)->toBe(0)
        ->and($result->eiCents)->toBe(0)
        ->and($result->cpp2Cents)->toBe(0)
        ->and($result->federalTaxCents)->toBe(0)
        ->and($result->provincialTaxCents)->toBe(0)
        ->and($result->netPayCents())->toBe(0);
});

test('periodNumber below 1 is floored to 1, matching Math.max(1, periodNumber) in the source', function (): void {
    $result = $this->calculator->calculate(new PaystubCalculationInput(
        grossPayCents: 148_875,
        periodNumber: 0,
        rateTable: $this->rates,
    ));

    expect($result->periodNumber)->toBe(1);
});
