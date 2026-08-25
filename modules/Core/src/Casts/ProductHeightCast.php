<?php

declare(strict_types=1);

namespace Modules\Core\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\ValueObjects\ProductHeight;

/**
 * @implements CastsAttributes<ProductHeight|null, ProductHeight|int|float|string|null>
 */
final class ProductHeightCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?ProductHeight
    {
        return $value === null ? null : ProductHeight::fromHundredths((int) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof ProductHeight ? $value->hundredths() : ProductHeight::fromCentimetres($value)->hundredths();
    }
}
