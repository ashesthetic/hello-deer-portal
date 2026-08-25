<?php

declare(strict_types=1);

namespace Modules\FuelVolume\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\BusinessDateCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\HasBusinessDate;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\Models\Store;
use Modules\FuelVolume\Enums\FuelGrade;
use Modules\FuelVolume\Enums\FuelVolumeEntryStatus;

/**
 * The parent record of a store's daily fuel-tank reading — see this
 * table's own migration docblock for why there is no foreign key to
 * daily_entries. $cascadeDeletes covers both child tables ('grades',
 * 'deliveries') as sibling relations, so one ->deleteWithReason() call
 * soft-deletes the whole tree under one correlation ID — see
 * .claude/rules/soft-deletes.md.
 *
 * @property int $store_id
 * @property CarbonImmutable $business_date
 * @property FuelVolumeEntryStatus $status
 * @property string|null $notes
 */
#[Audited(AuditTier::Financial)]
final class FuelVolumeEntry extends Model implements SoftDeletable
{
    use BelongsToStore, HasBusinessDate, SoftDeletes;

    /** @var array<int, string> */
    protected array $cascadeDeletes = ['grades', 'deliveries'];

    protected $fillable = [
        'store_id',
        'business_date',
        'status',
        'notes',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'business_date' => BusinessDateCast::class,
            'status' => FuelVolumeEntryStatus::class,
        ];
    }

    /**
     * @return HasMany<FuelVolumeEntryGrade, $this>
     */
    public function grades(): HasMany
    {
        return $this->hasMany(FuelVolumeEntryGrade::class);
    }

    /**
     * @return HasMany<FuelVolumeEntryDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(FuelVolumeEntryDelivery::class);
    }

    /**
     * @return HasMany<FuelVolumeEntryDelivery, $this>
     */
    public function deliveriesFor(FuelGrade $grade): HasMany
    {
        return $this->deliveries()->where('grade', $grade->value);
    }

    /**
     * @return HasOne<FuelVolumeEntryGrade, $this>
     */
    public function regular(): HasOne
    {
        return $this->hasOne(FuelVolumeEntryGrade::class)->where('grade', FuelGrade::Regular->value);
    }

    /**
     * @return HasOne<FuelVolumeEntryGrade, $this>
     */
    public function premium(): HasOne
    {
        return $this->hasOne(FuelVolumeEntryGrade::class)->where('grade', FuelGrade::Premium->value);
    }

    /**
     * @return HasOne<FuelVolumeEntryGrade, $this>
     */
    public function diesel(): HasOne
    {
        return $this->hasOne(FuelVolumeEntryGrade::class)->where('grade', FuelGrade::Diesel->value);
    }

    /**
     * A plain where('grade', ...) query, deliberately not a match over
     * regular()/premium()/diesel() — this is the one lookup point
     * FuelVolumeCalculator, the form, and the index all call per grade,
     * so it's the one place that must generalize to a future fourth
     * grade with zero other code touched. An early version of this
     * method dispatched through a match with no default arm instead;
     * adding a fourth FuelGrade case then threw UnhandledMatchError
     * here, caught during this module's own extensibility check — see
     * regular()/premium()/diesel() themselves for where naming three
     * fixed accessors is genuinely fine (a real future fourth grade
     * would want a real fourth named accessor too, same as this one
     * intentionally would not need touching).
     */
    public function gradeRow(FuelGrade $grade): ?FuelVolumeEntryGrade
    {
        return $this->grades()->where('grade', $grade->value)->first();
    }

    /**
     * Store lives in Core; allowed cross-module read
     * (docs/adr/0001-module-boundaries.md). Needed for Factory::for()'s
     * relation-name-guessing convention, same as DailyEntry::store().
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
