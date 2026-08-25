<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\FuelPriceCast;
use Modules\Core\Casts\FuelVolumeCast;
use Modules\Core\Casts\ProductHeightCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\ValueObjects\FuelPrice;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\Core\ValueObjects\ProductHeight;
use Modules\FuelVolume\Enums\FuelGrade;

/**
 * A cascade child of FuelVolumeEntry (see FuelVolumeEntry::$cascadeDeletes)
 * — one row per grade (regular, premium, diesel). All three rows always
 * exist alongside the parent, zeroed if unused. See this table's own
 * migration docblock and Modules\FuelVolume\Enums\FuelGrade for the case
 * list both the form panel and this model iterate.
 *
 * @property FuelGrade $grade
 * @property FuelVolume $tc_volume_ml
 * @property ProductHeight $product_height_mm_tenths
 * @property FuelPrice $price_per_litre_mills
 * @property FuelVolume $added_volume_ml materialized rollup — see migration docblock
 */
#[Audited(AuditTier::Financial)]
final class FuelVolumeEntryGrade extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    /**
     * added_volume_ml is deliberately absent — it's a materialized
     * rollup FuelVolumeEntryService writes via forceFill(), never a
     * form-submitted value. See this table's own migration docblock.
     */
    protected $fillable = [
        'store_id',
        'fuel_volume_entry_id',
        'grade',
        'tc_volume_ml',
        'product_height_mm_tenths',
        'price_per_litre_mills',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'grade' => FuelGrade::class,
            'tc_volume_ml' => FuelVolumeCast::class,
            'product_height_mm_tenths' => ProductHeightCast::class,
            'price_per_litre_mills' => FuelPriceCast::class,
            'added_volume_ml' => FuelVolumeCast::class,
        ];
    }

    public function fuelVolumeEntry(): BelongsTo
    {
        return $this->belongsTo(FuelVolumeEntry::class)->withTrashed();
    }
}
