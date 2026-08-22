<?php

declare(strict_types=1);

namespace Modules\Core\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\ValueObjects\FuelPrice;

/**
 * @implements CastsAttributes<FuelPrice|null, FuelPrice|int|float|string|null>
 */
final class FuelPriceCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?FuelPrice
    {
        return $value === null ? null : FuelPrice::fromThousandths((int) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof FuelPrice ? $value->thousandths() : FuelPrice::fromDollarsPerLitre($value)->thousandths();
    }
}
