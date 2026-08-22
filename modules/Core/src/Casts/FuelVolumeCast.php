<?php

declare(strict_types=1);

namespace Modules\Core\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\ValueObjects\FuelVolume;

/**
 * @implements CastsAttributes<FuelVolume|null, FuelVolume|int|float|string|null>
 */
final class FuelVolumeCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?FuelVolume
    {
        return $value === null ? null : FuelVolume::fromThousandths((int) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof FuelVolume ? $value->thousandths() : FuelVolume::fromLitres($value)->thousandths();
    }
}
