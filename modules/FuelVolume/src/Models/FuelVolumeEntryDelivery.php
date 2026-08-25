<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\FuelVolumeCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\FuelVolume\Enums\FuelGrade;

/**
 * A cascade child of FuelVolumeEntry (see FuelVolumeEntry::$cascadeDeletes)
 * — one row per delivery ticket, a sibling of FuelVolumeEntryGrade rather
 * than nested through one (see this table's own migration docblock).
 * FuelVolumeEntryGrade::added_volume_ml is the materialized sum of this
 * grade's rows here for the same fuel_volume_entry_id.
 *
 * @property FuelGrade $grade
 * @property string $ticket_number
 * @property FuelVolume $volume_ml
 */
#[Audited(AuditTier::Financial)]
final class FuelVolumeEntryDelivery extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'fuel_volume_entry_id',
        'grade',
        'ticket_number',
        'volume_ml',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'grade' => FuelGrade::class,
            'volume_ml' => FuelVolumeCast::class,
        ];
    }

    public function fuelVolumeEntry(): BelongsTo
    {
        return $this->belongsTo(FuelVolumeEntry::class)->withTrashed();
    }
}
