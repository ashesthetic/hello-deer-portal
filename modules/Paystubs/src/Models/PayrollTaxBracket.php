<?php

declare(strict_types=1);

namespace Modules\Paystubs\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
use Modules\Paystubs\ValueObjects\TaxBracket;

/**
 * One marginal-rate bracket belonging to one PayrollRateTable — see
 * that model's own docblock and this table's migration for the full
 * rationale, including the confirmed-live Alberta bracket bug ported
 * verbatim here.
 *
 * @property int $rate_table_id
 * @property TaxJurisdiction $jurisdiction
 * @property int $sort_order
 * @property Money|null $threshold_cents null = unbounded top bracket
 * @property Percentage $rate_basis_points
 * @property Money $k_cents
 * @property-read TaxBracket $calculationBracket
 */
#[Audited(AuditTier::Reference)]
final class PayrollTaxBracket extends Model implements SoftDeletable
{
    use SoftDeletes;

    protected $fillable = [
        'rate_table_id',
        'jurisdiction',
        'sort_order',
        'threshold_cents',
        'rate_basis_points',
        'k_cents',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'jurisdiction' => TaxJurisdiction::class,
            'threshold_cents' => MoneyCast::class,
            'rate_basis_points' => PercentageCast::class,
            'k_cents' => MoneyCast::class,
        ];
    }

    public function rateTable(): BelongsTo
    {
        return $this->belongsTo(PayrollRateTable::class, 'rate_table_id');
    }

    /**
     * The pure calculation-engine shape (integer cents / per-million
     * rate) — Modules\Paystubs\Services\PayrollCalculator never touches
     * Eloquent, so every persisted bracket crosses this bridge once,
     * here, on the way in.
     */
    protected function calculationBracket(): Attribute
    {
        return Attribute::make(
            get: fn (): TaxBracket => new TaxBracket(
                thresholdCents: $this->threshold_cents?->cents(),
                ratePerMillion: $this->rate_basis_points->basisPoints() * 100,
                kCents: $this->k_cents->cents(),
            ),
        );
    }
}
