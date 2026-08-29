<?php

declare(strict_types=1);

namespace Modules\Paystubs\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\MoneyCast;
use Modules\Core\Casts\PercentageCast;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\ValueObjects\Money;
use Modules\Core\ValueObjects\Percentage;
use Modules\Paystubs\Enums\TaxJurisdiction;
use Modules\Paystubs\ValueObjects\PayrollRateTable as CalculationRateTable;

/**
 * CPP/CPP2/EI/federal/Alberta constants for one tax year — see this
 * table's own migration and docs/payroll/phase-1-plan.md for the full
 * schema rationale. No BelongsToStore — the same documented exception
 * `tax_rates` already has (.claude/rules/migrations.md): these
 * constants aren't per-store data. Still soft-deletable regardless
 * (non-negotiable #4 has no exceptions).
 *
 * @property int $tax_year
 * @property string $source_citation
 * @property Percentage $cpp1_rate_basis_points
 * @property Percentage $cpp1_enhanced_rate_basis_points
 * @property Percentage $cpp1_base_rate_basis_points
 * @property Money $cpp1_max_contribution_cents
 * @property Money $cpp1_max_base_credit_cents
 * @property Money $cpp1_basic_exemption_per_period_cents
 * @property Percentage $cpp2_rate_basis_points
 * @property Money $cpp2_lower_threshold_cents
 * @property Money $cpp2_upper_threshold_cents
 * @property Money $cpp2_max_contribution_cents
 * @property Percentage $ei_rate_basis_points
 * @property Money $ei_max_premium_cents
 * @property Percentage $federal_credit_rate_basis_points
 * @property Percentage $alberta_credit_rate_basis_points
 * @property Money $alberta_bpa_cents
 * @property Money $federal_cea_cents
 * @property Money $federal_bpaf_full_cents
 * @property Money $federal_bpaf_minimum_cents
 * @property Money $federal_bpaf_threshold_low_cents
 * @property Money $federal_bpaf_threshold_high_cents
 * @property int $federal_bpaf_slope_numerator
 * @property int $federal_bpaf_slope_denominator
 * @property Money $alberta_k5p_threshold_cents
 * @property Collection<int, PayrollTaxBracket> $brackets
 */
#[Audited(AuditTier::Reference)]
final class PayrollRateTable extends Model implements SoftDeletable
{
    use SoftDeletes;

    /** @var list<string> */
    protected array $cascadeDeletes = ['brackets'];

    protected $fillable = [
        'tax_year',
        'source_citation',
        'cpp1_rate_basis_points',
        'cpp1_enhanced_rate_basis_points',
        'cpp1_base_rate_basis_points',
        'cpp1_max_contribution_cents',
        'cpp1_max_base_credit_cents',
        'cpp1_basic_exemption_per_period_cents',
        'cpp2_rate_basis_points',
        'cpp2_lower_threshold_cents',
        'cpp2_upper_threshold_cents',
        'cpp2_max_contribution_cents',
        'ei_rate_basis_points',
        'ei_max_premium_cents',
        'federal_credit_rate_basis_points',
        'alberta_credit_rate_basis_points',
        'alberta_bpa_cents',
        'federal_cea_cents',
        'federal_bpaf_full_cents',
        'federal_bpaf_minimum_cents',
        'federal_bpaf_threshold_low_cents',
        'federal_bpaf_threshold_high_cents',
        'federal_bpaf_slope_numerator',
        'federal_bpaf_slope_denominator',
        'alberta_k5p_threshold_cents',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'cpp1_rate_basis_points' => PercentageCast::class,
            'cpp1_enhanced_rate_basis_points' => PercentageCast::class,
            'cpp1_base_rate_basis_points' => PercentageCast::class,
            'cpp1_max_contribution_cents' => MoneyCast::class,
            'cpp1_max_base_credit_cents' => MoneyCast::class,
            'cpp1_basic_exemption_per_period_cents' => MoneyCast::class,
            'cpp2_rate_basis_points' => PercentageCast::class,
            'cpp2_lower_threshold_cents' => MoneyCast::class,
            'cpp2_upper_threshold_cents' => MoneyCast::class,
            'cpp2_max_contribution_cents' => MoneyCast::class,
            'ei_rate_basis_points' => PercentageCast::class,
            'ei_max_premium_cents' => MoneyCast::class,
            'federal_credit_rate_basis_points' => PercentageCast::class,
            'alberta_credit_rate_basis_points' => PercentageCast::class,
            'alberta_bpa_cents' => MoneyCast::class,
            'federal_cea_cents' => MoneyCast::class,
            'federal_bpaf_full_cents' => MoneyCast::class,
            'federal_bpaf_minimum_cents' => MoneyCast::class,
            'federal_bpaf_threshold_low_cents' => MoneyCast::class,
            'federal_bpaf_threshold_high_cents' => MoneyCast::class,
            'alberta_k5p_threshold_cents' => MoneyCast::class,
        ];
    }

    public function brackets(): HasMany
    {
        return $this->hasMany(PayrollTaxBracket::class, 'rate_table_id');
    }

    /**
     * The reverse of toCalculationRateTable() — persists a pure
     * Modules\Paystubs\ValueObjects\PayrollRateTable (and its bracket
     * lists) as a real row + child PayrollTaxBracket rows. Used by
     * tests and by whatever eventually seeds the real 2026 row
     * (Phase 8) from PayrollRateTable::fromSourceB2026Constants() —
     * one place translates the pure VO's per-million scale to this
     * model's basis-points columns, not scattered call sites each
     * doing their own *100 conversion.
     */
    public static function createFromCalculationRateTable(CalculationRateTable $source): self
    {
        // Every *_cents field below is wrapped in Money::fromCents() —
        // $source's own properties are already plain integer cents
        // (Modules\Paystubs\ValueObjects\PayrollRateTable is a pure,
        // cast-free VO), and MoneyCast::set() treats a bare int as
        // *dollars*, not cents. Passing one through unwrapped would
        // silently multiply every constant by 100 — caught by
        // modules/Paystubs/tests/Unit/PayrollRateTableRoundTripTest.php
        // after this exact bug slipped past PHPStan and every other
        // test in this phase, since none of them previously compared
        // a DB round-tripped rate table's values back against the
        // original VO.
        $model = self::create([
            'tax_year' => $source->taxYear,
            'source_citation' => $source->sourceCitation,
            'cpp1_rate_basis_points' => Percentage::fromBasisPoints(intdiv($source->cpp1RatePerMillion, 100)),
            'cpp1_enhanced_rate_basis_points' => Percentage::fromBasisPoints(intdiv($source->cpp1EnhancedRatePerMillion, 100)),
            'cpp1_base_rate_basis_points' => Percentage::fromBasisPoints(intdiv($source->cpp1BaseRatePerMillion, 100)),
            'cpp1_max_contribution_cents' => Money::fromCents($source->cpp1MaxContributionCents),
            'cpp1_max_base_credit_cents' => Money::fromCents($source->cpp1MaxBaseCreditCents),
            'cpp1_basic_exemption_per_period_cents' => Money::fromCents($source->cpp1BasicExemptionPerPeriodCents),
            'cpp2_rate_basis_points' => Percentage::fromBasisPoints(intdiv($source->cpp2RatePerMillion, 100)),
            'cpp2_lower_threshold_cents' => Money::fromCents($source->cpp2LowerThresholdCents),
            'cpp2_upper_threshold_cents' => Money::fromCents($source->cpp2UpperThresholdCents),
            'cpp2_max_contribution_cents' => Money::fromCents($source->cpp2MaxContributionCents),
            'ei_rate_basis_points' => Percentage::fromBasisPoints(intdiv($source->eiRatePerMillion, 100)),
            'ei_max_premium_cents' => Money::fromCents($source->eiMaxPremiumCents),
            'federal_credit_rate_basis_points' => Percentage::fromBasisPoints(intdiv($source->federalCreditRatePerMillion, 100)),
            'alberta_credit_rate_basis_points' => Percentage::fromBasisPoints(intdiv($source->albertaCreditRatePerMillion, 100)),
            'alberta_bpa_cents' => Money::fromCents($source->albertaBpaCents),
            'federal_cea_cents' => Money::fromCents($source->federalCeaCents),
            'federal_bpaf_full_cents' => Money::fromCents($source->federalBpafFullCents),
            'federal_bpaf_minimum_cents' => Money::fromCents($source->federalBpafMinimumCents),
            'federal_bpaf_threshold_low_cents' => Money::fromCents($source->federalBpafThresholdLowCents),
            'federal_bpaf_threshold_high_cents' => Money::fromCents($source->federalBpafThresholdHighCents),
            'federal_bpaf_slope_numerator' => $source->federalBpafSlopeNumerator,
            'federal_bpaf_slope_denominator' => $source->federalBpafSlopeDenominator,
            'alberta_k5p_threshold_cents' => Money::fromCents($source->albertaK5pThresholdCents),
        ]);

        $createBrackets = function (TaxJurisdiction $jurisdiction, array $brackets) use ($model): void {
            foreach ($brackets as $index => $bracket) {
                $model->brackets()->create([
                    'jurisdiction' => $jurisdiction,
                    'sort_order' => $index,
                    'threshold_cents' => $bracket->thresholdCents === null ? null : Money::fromCents($bracket->thresholdCents),
                    'rate_basis_points' => Percentage::fromBasisPoints(intdiv($bracket->ratePerMillion, 100)),
                    'k_cents' => Money::fromCents($bracket->kCents),
                ]);
            }
        };

        $createBrackets(TaxJurisdiction::Federal, $source->federalBrackets);
        $createBrackets(TaxJurisdiction::Alberta, $source->albertaBrackets);

        return $model->fresh(['brackets']);
    }

    /**
     * The pure calculation-engine shape
     * (Modules\Paystubs\ValueObjects\PayrollRateTable) —
     * PayrollCalculator never touches Eloquent, so every real
     * calculation crosses this bridge once, here.
     */
    public function toCalculationRateTable(): CalculationRateTable
    {
        $ordered = fn (TaxJurisdiction $jurisdiction) => $this->brackets
            ->where('jurisdiction', $jurisdiction)
            ->sortBy('sort_order')
            ->values()
            ->map(fn (PayrollTaxBracket $bracket) => $bracket->calculationBracket)
            ->all();

        return new CalculationRateTable(
            taxYear: $this->tax_year,
            sourceCitation: $this->source_citation,
            cpp1RatePerMillion: $this->cpp1_rate_basis_points->basisPoints() * 100,
            cpp1EnhancedRatePerMillion: $this->cpp1_enhanced_rate_basis_points->basisPoints() * 100,
            cpp1BaseRatePerMillion: $this->cpp1_base_rate_basis_points->basisPoints() * 100,
            cpp1MaxContributionCents: $this->cpp1_max_contribution_cents->cents(),
            cpp1MaxBaseCreditCents: $this->cpp1_max_base_credit_cents->cents(),
            cpp1BasicExemptionPerPeriodCents: $this->cpp1_basic_exemption_per_period_cents->cents(),
            cpp2RatePerMillion: $this->cpp2_rate_basis_points->basisPoints() * 100,
            cpp2LowerThresholdCents: $this->cpp2_lower_threshold_cents->cents(),
            cpp2UpperThresholdCents: $this->cpp2_upper_threshold_cents->cents(),
            cpp2MaxContributionCents: $this->cpp2_max_contribution_cents->cents(),
            eiRatePerMillion: $this->ei_rate_basis_points->basisPoints() * 100,
            eiMaxPremiumCents: $this->ei_max_premium_cents->cents(),
            federalCreditRatePerMillion: $this->federal_credit_rate_basis_points->basisPoints() * 100,
            albertaCreditRatePerMillion: $this->alberta_credit_rate_basis_points->basisPoints() * 100,
            albertaBpaCents: $this->alberta_bpa_cents->cents(),
            federalCeaCents: $this->federal_cea_cents->cents(),
            federalBpafFullCents: $this->federal_bpaf_full_cents->cents(),
            federalBpafMinimumCents: $this->federal_bpaf_minimum_cents->cents(),
            federalBpafThresholdLowCents: $this->federal_bpaf_threshold_low_cents->cents(),
            federalBpafThresholdHighCents: $this->federal_bpaf_threshold_high_cents->cents(),
            federalBpafSlopeNumerator: $this->federal_bpaf_slope_numerator,
            federalBpafSlopeDenominator: $this->federal_bpaf_slope_denominator,
            albertaK5pThresholdCents: $this->alberta_k5p_threshold_cents->cents(),
            federalBrackets: $ordered(TaxJurisdiction::Federal),
            albertaBrackets: $ordered(TaxJurisdiction::Alberta),
        );
    }
}
