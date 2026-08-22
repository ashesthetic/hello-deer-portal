<?php

declare(strict_types=1);

namespace Modules\Core\Casts;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\ValueObjects\BusinessDay;

/**
 * Serializes a `business_date` DATE column to/from a CarbonImmutable.
 * Deliberately dumb — it only converts between a Y-m-d DB string and a
 * CarbonImmutable/BusinessDay label; it does not derive the label from
 * an instant itself (that's Modules\Core\Concerns\HasBusinessDate's
 * job, via BusinessDayResolver). Pair the two on any shift/financial
 * model — see .claude/rules/datetime.md.
 *
 * @implements CastsAttributes<CarbonImmutable|null, BusinessDay|DateTimeInterface|string|null>
 */
final class BusinessDateCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        return $value === null
            ? null
            : CarbonImmutable::createFromFormat('!Y-m-d', $value, config('core.display_timezone'));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof BusinessDay) {
            return $value->label();
        }

        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->format('Y-m-d');
        }

        return (string) $value;
    }
}
