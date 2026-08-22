<?php

declare(strict_types=1);

namespace Modules\Core\Casts;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Guarantees the PHP-side value is always a CarbonImmutable explicitly
 * in UTC — defensive even though storage should already be UTC, so a
 * future MySQL session-timezone misconfiguration can't silently drift a
 * bare `datetime` cast's interpretation. Read via
 * Modules\Core\Support\AppDate's display methods, never formatted
 * ad hoc.
 *
 * @implements CastsAttributes<CarbonImmutable|null, DateTimeInterface|string|null>
 */
final class UtcDateTimeCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::parse($value, 'UTC')->utc();
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        $instant = $value instanceof DateTimeInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::parse($value);

        return $instant->utc()->format('Y-m-d H:i:s');
    }
}
