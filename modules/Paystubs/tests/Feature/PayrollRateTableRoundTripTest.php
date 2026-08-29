<?php

declare(strict_types=1);

use Modules\Paystubs\Models\PayrollRateTable;
use Modules\Paystubs\Services\PayrollCalculator;
use Modules\Paystubs\ValueObjects\PayrollRateTable as CalculationRateTable;
use Modules\Paystubs\ValueObjects\PaystubCalculationInput;

/**
 * Persisting a rate table and reading it back must reproduce the exact
 * same constants the pure VO started with — not a scaled-by-100
 * version of them. This is the test that would have caught the
 * dollars-vs-cents bug PayrollRateTable::createFromCalculationRateTable()
 * had until this phase: every prior test in this phase constructed the
 * calculator's rate table directly from
 * PayrollRateTable::fromSourceB2026Constants() and never actually
 * exercised the DB round-trip, so a systematic *100 error on every
 * dollar constant went undetected by 45 passing tests.
 */
test('every constant survives create -> read -> toCalculationRateTable() unchanged', function (): void {
    $source = CalculationRateTable::fromSourceB2026Constants();
    $persisted = PayrollRateTable::createFromCalculationRateTable($source)->fresh(['brackets']);

    $roundTripped = $persisted->toCalculationRateTable();

    expect($roundTripped->taxYear)->toBe($source->taxYear)
        ->and($roundTripped->cpp1RatePerMillion)->toBe($source->cpp1RatePerMillion)
        ->and($roundTripped->cpp1EnhancedRatePerMillion)->toBe($source->cpp1EnhancedRatePerMillion)
        ->and($roundTripped->cpp1BaseRatePerMillion)->toBe($source->cpp1BaseRatePerMillion)
        ->and($roundTripped->cpp1MaxContributionCents)->toBe($source->cpp1MaxContributionCents)
        ->and($roundTripped->cpp1MaxBaseCreditCents)->toBe($source->cpp1MaxBaseCreditCents)
        ->and($roundTripped->cpp1BasicExemptionPerPeriodCents)->toBe($source->cpp1BasicExemptionPerPeriodCents)
        ->and($roundTripped->cpp2RatePerMillion)->toBe($source->cpp2RatePerMillion)
        ->and($roundTripped->cpp2LowerThresholdCents)->toBe($source->cpp2LowerThresholdCents)
        ->and($roundTripped->cpp2UpperThresholdCents)->toBe($source->cpp2UpperThresholdCents)
        ->and($roundTripped->cpp2MaxContributionCents)->toBe($source->cpp2MaxContributionCents)
        ->and($roundTripped->eiRatePerMillion)->toBe($source->eiRatePerMillion)
        ->and($roundTripped->eiMaxPremiumCents)->toBe($source->eiMaxPremiumCents)
        ->and($roundTripped->federalCreditRatePerMillion)->toBe($source->federalCreditRatePerMillion)
        ->and($roundTripped->albertaCreditRatePerMillion)->toBe($source->albertaCreditRatePerMillion)
        ->and($roundTripped->albertaBpaCents)->toBe($source->albertaBpaCents)
        ->and($roundTripped->federalCeaCents)->toBe($source->federalCeaCents)
        ->and($roundTripped->federalBpafFullCents)->toBe($source->federalBpafFullCents)
        ->and($roundTripped->federalBpafMinimumCents)->toBe($source->federalBpafMinimumCents)
        ->and($roundTripped->federalBpafThresholdLowCents)->toBe($source->federalBpafThresholdLowCents)
        ->and($roundTripped->federalBpafThresholdHighCents)->toBe($source->federalBpafThresholdHighCents)
        ->and($roundTripped->federalBpafSlopeNumerator)->toBe($source->federalBpafSlopeNumerator)
        ->and($roundTripped->federalBpafSlopeDenominator)->toBe($source->federalBpafSlopeDenominator)
        ->and($roundTripped->albertaK5pThresholdCents)->toBe($source->albertaK5pThresholdCents);

    expect($roundTripped->federalBrackets)->toHaveCount(count($source->federalBrackets));
    foreach ($source->federalBrackets as $i => $bracket) {
        expect($roundTripped->federalBrackets[$i]->thresholdCents)->toBe($bracket->thresholdCents)
            ->and($roundTripped->federalBrackets[$i]->ratePerMillion)->toBe($bracket->ratePerMillion)
            ->and($roundTripped->federalBrackets[$i]->kCents)->toBe($bracket->kCents);
    }

    expect($roundTripped->albertaBrackets)->toHaveCount(count($source->albertaBrackets));
    foreach ($source->albertaBrackets as $i => $bracket) {
        expect($roundTripped->albertaBrackets[$i]->thresholdCents)->toBe($bracket->thresholdCents)
            ->and($roundTripped->albertaBrackets[$i]->ratePerMillion)->toBe($bracket->ratePerMillion)
            ->and($roundTripped->albertaBrackets[$i]->kCents)->toBe($bracket->kCents);
    }
});

test('a real calculation through the DB-persisted rate table matches the same input run against the pure VO directly', function (): void {
    $persisted = PayrollRateTable::createFromCalculationRateTable(CalculationRateTable::fromSourceB2026Constants())
        ->fresh(['brackets']);

    $calculator = new PayrollCalculator;

    $fromDb = $calculator->calculate(new PaystubCalculationInput(
        grossPayCents: 148_875, // $1,488.75, Employee A period 1 from the golden fixtures
        periodNumber: 1,
        rateTable: $persisted->toCalculationRateTable(),
    ));

    $fromPureVo = $calculator->calculate(new PaystubCalculationInput(
        grossPayCents: 148_875,
        periodNumber: 1,
        rateTable: CalculationRateTable::fromSourceB2026Constants(),
    ));

    expect($fromDb->cpp1Cents)->toBe($fromPureVo->cpp1Cents)
        ->and($fromDb->eiCents)->toBe($fromPureVo->eiCents)
        ->and($fromDb->federalTaxCents)->toBe($fromPureVo->federalTaxCents)
        ->and($fromDb->provincialTaxCents)->toBe($fromPureVo->provincialTaxCents)
        // And, since the pure-VO path already matches Employee A
        // period 1's real stored figures for cpp1 (the fixture
        // reproduction test in PayrollCalculatorFixturesTest.php),
        // the DB-sourced path must too:
        ->and($fromDb->cpp1Cents)->toBe(7_990);
});
