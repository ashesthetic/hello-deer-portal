<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Illuminate\Support\Carbon;
use Modules\Core\Attributes\Audited;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;

/**
 * A named, dated tax rate — e.g. GST at 5% for Alberta (no PST). This is
 * deliberately just a lookup table, not a tax engine: Core leaves the
 * concept in place (stored as integer basis points, never a float) so
 * the Entry module doesn't hardcode 0.05 when it starts calculating GST
 * on sales. Rate history is kept (rows aren't updated in place) so a
 * future rate change doesn't rewrite historical figures.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $jurisdiction
 * @property int $rate_basis_points
 * @property Carbon $effective_from
 * @property bool $is_active
 */
#[Audited(AuditTier::Reference)]
final class TaxRate extends Model implements SoftDeletable
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'jurisdiction', 'rate_basis_points', 'effective_from', 'is_active'];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The currently effective rate for a given code (default: GST).
     */
    public static function current(string $code = 'GST'): ?self
    {
        return self::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->where('effective_from', '<=', now())
            ->orderByDesc('effective_from')
            ->first();
    }

    /**
     * The rate as an exact decimal fraction string, e.g. "0.0500" — use
     * with Modules\Core\ValueObjects\Money::multiply(), never a float.
     */
    public function asFraction(): string
    {
        return bcdiv((string) $this->rate_basis_points, '10000', 4);
    }
}
