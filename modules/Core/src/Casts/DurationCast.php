<?php

declare(strict_types=1);

namespace Modules\Core\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\ValueObjects\Duration;

/**
 * Same get()/set() shape as MoneyCast/FuelVolumeCast, with one
 * deliberate difference: set() treats a raw scalar as an already-exact
 * minute count, not a display-unit (hours) value. Money/FuelVolume can
 * accept a raw display-unit scalar because dollars/litres are exact at
 * their value object's own scale; hours are not exact at the minute
 * scale (see Modules\Core\ValueObjects\Duration's own docblock), so a
 * raw scalar here is never interpreted as hours — anything arriving as
 * "8.5" or "8:30" must already have been resolved to minutes upstream
 * (the duration form input), before it ever reaches this cast.
 *
 * @implements CastsAttributes<Duration|null, Duration|int|null>
 */
final class DurationCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Duration
    {
        return $value === null ? null : Duration::fromMinutes((int) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof Duration ? $value->minutes() : (int) $value;
    }
}
