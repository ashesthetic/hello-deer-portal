<?php

declare(strict_types=1);

namespace Modules\Core\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\ValueObjects\Percentage;

/**
 * @implements CastsAttributes<Percentage|null, Percentage|int|float|string|null>
 */
final class PercentageCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Percentage
    {
        return $value === null ? null : Percentage::fromBasisPoints((int) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof Percentage ? $value->basisPoints() : Percentage::fromPercent($value)->basisPoints();
    }
}
