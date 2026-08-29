<?php

declare(strict_types=1);

namespace Modules\Paystubs\ValueObjects;

/**
 * CPP/CPP2/EI/federal/Alberta constants for one tax year — passed into
 * Modules\Paystubs\Services\PayrollCalculator, never looked up by it.
 * "Never read 'current year' constants inside the calculator" (Phase 3
 * brief) is what this class exists to satisfy: a calculation is only
 * ever as of whichever PayrollRateTable instance the caller supplies,
 * so a historical paystub recomputed later is unaffected by a newer
 * tax year's table ever being added.
 *
 * Every rate is an integer scaled by RATE_SCALE (parts-per-million) —
 * never a float, per the brief's "no floats anywhere, including
 * intermediates." All of Source B's rates (5.95%, 1.63%, 4%, 8%, 14%,
 * 25%, …) terminate cleanly at 6 decimal digits, so parts-per-million
 * loses no precision versus the source's own decimal literals.
 *
 * Phase 4 persists this as `payroll_rate_tables` +
 * `payroll_tax_brackets` (docs/payroll/phase-1-plan.md); this class is
 * the pure, framework-free shape Phase 3 needs before that table
 * exists. fromSourceB2026Constants() is not a database lookup — it's a
 * literal, hardcoded mirror of the exact constants extracted in
 * docs/payroll/legacy-findings.md §3, useful both for tests now and as
 * the literal seed data for the real 2026 row once Phase 4 exists.
 * Per Open Question 2 in that findings doc, whether "2026" is actually
 * the correct CRA vintage for these numbers is still unconfirmed —
 * this factory reproduces Source B exactly, it does not independently
 * verify it.
 */
final class PayrollRateTable
{
    /** Scale used for every *RatePerMillion property — 1,000,000 = 100%. */
    public const int RATE_SCALE = 1_000_000;

    /**
     * @param  list<TaxBracket>  $federalBrackets  ordered ascending by threshold, last entry's threshold null
     * @param  list<TaxBracket>  $albertaBrackets  ordered ascending by threshold, last entry's threshold null
     */
    public function __construct(
        public readonly int $taxYear,
        public readonly string $sourceCitation,

        public readonly int $cpp1RatePerMillion,
        public readonly int $cpp1EnhancedRatePerMillion,
        public readonly int $cpp1BaseRatePerMillion,
        public readonly int $cpp1MaxContributionCents,
        public readonly int $cpp1MaxBaseCreditCents,
        public readonly int $cpp1BasicExemptionPerPeriodCents,

        public readonly int $cpp2RatePerMillion,
        public readonly int $cpp2LowerThresholdCents,
        public readonly int $cpp2UpperThresholdCents,
        public readonly int $cpp2MaxContributionCents,

        public readonly int $eiRatePerMillion,
        public readonly int $eiMaxPremiumCents,

        public readonly int $federalCreditRatePerMillion,
        public readonly int $albertaCreditRatePerMillion,
        public readonly int $albertaBpaCents,
        public readonly int $federalCeaCents,

        public readonly int $federalBpafFullCents,
        public readonly int $federalBpafMinimumCents,
        public readonly int $federalBpafThresholdLowCents,
        public readonly int $federalBpafThresholdHighCents,
        public readonly int $federalBpafSlopeNumerator,
        public readonly int $federalBpafSlopeDenominator,

        /**
         * The Alberta K5P supplemental-credit threshold — $4,896.00 in
         * Source B (lib/t4127.js:114), with no `[N]`-style citation
         * comment there unlike nearly every other constant in that
         * file (findings §3, Open Question 10). Ported verbatim
         * regardless, per the same "match Source B exactly" ruling
         * that governs the rest of this table.
         */
        public readonly int $albertaK5pThresholdCents,

        public readonly array $federalBrackets,
        public readonly array $albertaBrackets,
    ) {}

    /**
     * The exact constants read from
     * hello-deer-apps/payroll/lib/t4127.js:9-44, including the
     * confirmed-live Alberta bracket bug (rate 122 instead of the
     * presumed-correct 0.12, threshold $185,111) — ported verbatim per
     * your Phase 3 ruling, guarded rather than silently corrected. See
     * PayrollCalculator::applyBrackets() for the guard itself.
     */
    public static function fromSourceB2026Constants(): self
    {
        return new self(
            taxYear: 2026,
            sourceCitation: 'hello-deer-apps/payroll/lib/t4127.js:1-44 — "CRA T4127 Payroll Deductions '.
                'Formulas — 122nd Edition (2026)"; vintage unconfirmed against an external CRA source, '.
                'see docs/payroll/legacy-findings.md Open Question 2.',

            cpp1RatePerMillion: 59_500,           // 5.95%
            cpp1EnhancedRatePerMillion: 10_000,    // 1.00% — the CPP2/"enhanced" portion used by F5A
            cpp1BaseRatePerMillion: 49_500,        // 4.95% — used for K2/K2P credit calc
            cpp1MaxContributionCents: 423_045,     // $4,230.45
            cpp1MaxBaseCreditCents: 351_945,       // $3,519.45
            cpp1BasicExemptionPerPeriodCents: 14_583, // $145.83 — literal per-period figure, "drop 3rd digit" per source comment, not 3500/24 recomputed

            cpp2RatePerMillion: 40_000,            // 4%
            cpp2LowerThresholdCents: 7_460_000,    // $74,600.00
            cpp2UpperThresholdCents: 8_500_000,    // $85,000.00
            cpp2MaxContributionCents: 41_600,       // $416.00

            eiRatePerMillion: 16_300,               // 1.63%
            eiMaxPremiumCents: 112_307,             // $1,123.07

            federalCreditRatePerMillion: 140_000,   // 14%
            albertaCreditRatePerMillion: 80_000,    // 8%
            albertaBpaCents: 2_276_900,             // $22,769.00 — flat, not income-tested (unlike federal BPAF below)
            federalCeaCents: 150_100,               // $1,501.00 — Canada Employment Amount cap

            federalBpafFullCents: 1_645_200,        // $16,452
            federalBpafMinimumCents: 1_482_900,     // $14,829
            federalBpafThresholdLowCents: 18_144_000,  // $181,440
            federalBpafThresholdHighCents: 25_848_200, // $258,482
            federalBpafSlopeNumerator: 1_623,
            federalBpafSlopeDenominator: 77_042,

            albertaK5pThresholdCents: 489_600,      // $4,896.00

            federalBrackets: [
                new TaxBracket(5_852_300, 140_000, 0),
                new TaxBracket(11_704_500, 205_000, 380_400),
                new TaxBracket(18_144_000, 260_000, 1_024_100),
                new TaxBracket(25_848_200, 290_000, 1_568_500),
                new TaxBracket(null, 330_000, 2_602_400),
            ],

            albertaBrackets: [
                new TaxBracket(6_120_000, 80_000, 0),
                new TaxBracket(15_425_900, 100_000, 122_400),
                // Confirmed-live bug (findings §3): rate is 122, not
                // the presumed 0.12 — i.e. 122_000_000 per-million,
                // twelve thousand times too large. Ported verbatim.
                new TaxBracket(18_511_100, 122_000_000, 430_900),
                new TaxBracket(24_681_300, 130_000, 616_000),
                new TaxBracket(37_022_000, 140_000, 862_800),
                new TaxBracket(null, 150_000, 1_233_100),
            ],
        );
    }
}
