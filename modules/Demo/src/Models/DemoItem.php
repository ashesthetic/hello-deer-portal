<?php

declare(strict_types=1);

namespace Modules\Demo\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\MoneyCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\Money;

/**
 * A throwaway model that exercises the whole stack — store scoping,
 * audit trail, soft deletes, money casting, a policy, a factory, a
 * feature test. Delete this module once you've seen the pattern.
 *
 * @property Money $unit_price_cents Despite the name, this attribute
 *                                   accesses as a Money value object —
 *                                   the _cents suffix documents the
 *                                   underlying storage, not the PHP type.
 */
#[Audited(AuditTier::Operational)]
final class DemoItem extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'name',
        'quantity',
        'unit_price_cents',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_cents' => MoneyCast::class,
        ];
    }

    /**
     * Store lives in Core; this is exactly the kind of cross-module read
     * the Contracts/events rule in docs/adr/0001-module-boundaries.md
     * allows — Core is the one module everything may depend on directly.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
