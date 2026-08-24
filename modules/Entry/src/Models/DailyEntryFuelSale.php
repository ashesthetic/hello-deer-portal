<?php

declare(strict_types=1);

namespace Modules\Entry\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\FuelVolumeCast;
use Modules\Core\Casts\MoneyCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\ValueObjects\FuelPrice;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Enums\FuelGrade;

/**
 * A cascade child of DailyEntry (see DailyEntry::$cascadeDeletes) — one
 * row per fuel grade (regular, midgrade, premium, diesel). All four rows
 * always exist alongside the parent, zeroed if unused. See this table's
 * own migration docblock and Modules\Entry\Enums\FuelGrade for the case
 * list both the form panel and this model iterate.
 *
 * @property FuelVolume $volume_thousandths
 * @property Money $sale_cents
 * @property-read FuelPrice|null $avg_price
 */
#[Audited(AuditTier::Financial)]
final class DailyEntryFuelSale extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'daily_entry_id',
        'grade',
        'volume_thousandths',
        'sale_cents',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'grade' => FuelGrade::class,
            'volume_thousandths' => FuelVolumeCast::class,
            'sale_cents' => MoneyCast::class,
        ];
    }

    /**
     * NOT a column — see this table's migration docblock. sale_cents /
     * volume_thousandths, null when volume is zero (an average price has
     * no meaning with nothing to divide by) rather than a
     * division-by-zero error. The rounding here is the exact inverse of
     * FuelPrice::multiplyBy()'s own cents-from-price derivation — see
     * that method's docblock for the x10 / x10_000 scaling this mirrors.
     */
    protected function avgPrice(): Attribute
    {
        return Attribute::make(get: function (): ?FuelPrice {
            $volumeThousandths = $this->volume_thousandths->thousandths();

            if ($volumeThousandths === 0) {
                return null;
            }

            $numerator = $this->sale_cents->cents() * 10_000;
            $priceThousandths = intdiv($numerator + intdiv($volumeThousandths, 2), $volumeThousandths);

            return FuelPrice::fromThousandths($priceThousandths);
        });
    }

    public function dailyEntry(): BelongsTo
    {
        return $this->belongsTo(DailyEntry::class)->withTrashed();
    }
}
