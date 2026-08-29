<?php

declare(strict_types=1);

namespace Modules\Paystubs\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\DurationCast;
use Modules\Core\Casts\PlainDateCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\ValueObjects\Duration;

/**
 * Provenance: one row per Modules\WorkHours\Models\WorkHour that fed a
 * Paystub's worked_minutes_snapshot. work_hour_id is a snapshot
 * pointer, not a live join — see this table's own migration docblock.
 *
 * @property CarbonImmutable $work_date_snapshot
 * @property Duration $worked_minutes_snapshot
 */
#[Audited(AuditTier::Financial)]
final class PaystubHourSource extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'paystub_id',
        'work_hour_id',
        'work_date_snapshot',
        'worked_minutes_snapshot',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'work_date_snapshot' => PlainDateCast::class,
            'worked_minutes_snapshot' => DurationCast::class,
        ];
    }

    public function paystub(): BelongsTo
    {
        return $this->belongsTo(Paystub::class);
    }
}
