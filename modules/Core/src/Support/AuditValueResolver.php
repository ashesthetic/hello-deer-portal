<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use BackedEnum;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Modules\Core\Casts\BusinessDateCast;
use Modules\Core\Casts\FuelPriceCast;
use Modules\Core\Casts\FuelVolumeCast;
use Modules\Core\Casts\MoneyCast;
use Modules\Core\Casts\UtcDateTimeCast;
use Modules\Core\ValueObjects\FuelPrice;
use Modules\Core\ValueObjects\FuelVolume;
use Modules\Core\ValueObjects\Money;
use ReflectionException;
use ReflectionProperty;
use ValueError;

/**
 * Turns a raw stored value into what a human should see on the audit
 * history timeline — resolved at render time, never at write time (the
 * `changes` column always holds the raw value; see
 * .claude/rules/auditing.md). Precedence:
 *
 * 1. An explicit per-model override (`public static array $auditResolvers`,
 *    column => callable) — the escape hatch for anything the automatic
 *    heuristics below get wrong.
 * 2. Cast introspection — a MoneyCast/FuelPriceCast/FuelVolumeCast column
 *    formats through the matching value object; a date/business-date
 *    cast goes through AppDate; a boolean cast reads Yes/No; a backed
 *    enum cast reads label() (falling back to ->name).
 * 3. A `{relation}_id` naming-convention fallback to the matching
 *    BelongsTo relation's label, reusing AuditSubjectLabel's chain.
 * 4. The raw scalar, as a string.
 *
 * Chosen over requiring every model to declare resolvers because casts
 * already carry almost all of this information for free (they're
 * declared for unrelated reasons — reading the value back as a Money
 * instance — and this reuses that, rather than asking every model to say
 * it twice). The override array stays available for genuine exceptions,
 * not as a mandatory chore.
 */
final class AuditValueResolver
{
    public static function resolve(string $modelClass, string $column, mixed $rawValue): string
    {
        if ($rawValue === null) {
            return (string) config('core.null_placeholder', '—');
        }

        return self::viaModelOverride($modelClass, $column, $rawValue)
            ?? self::viaCast($modelClass, $column, $rawValue)
            ?? self::viaForeignKeyConvention($modelClass, $column, $rawValue)
            ?? self::viaScalar($rawValue);
    }

    private static function viaModelOverride(string $modelClass, string $column, mixed $rawValue): ?string
    {
        $resolver = self::modelResolvers($modelClass)[$column] ?? null;

        return is_callable($resolver) ? (string) $resolver($rawValue) : null;
    }

    private static function viaCast(string $modelClass, string $column, mixed $rawValue): ?string
    {
        $cast = self::castFor($modelClass, $column);

        if ($cast === null) {
            return null;
        }

        return match (true) {
            $cast === MoneyCast::class => Money::fromCents((int) $rawValue)->format(),
            $cast === FuelPriceCast::class => FuelPrice::fromThousandths((int) $rawValue)->format(),
            $cast === FuelVolumeCast::class => FuelVolume::fromThousandths((int) $rawValue)->format(),
            in_array($cast, [BusinessDateCast::class, UtcDateTimeCast::class, 'datetime', 'immutable_datetime', 'date'], true) => AppDate::smart((string) $rawValue),
            in_array($cast, ['boolean', 'bool'], true) => $rawValue ? 'Yes' : 'No',
            enum_exists($cast) && is_a($cast, BackedEnum::class, true) => self::enumLabel($cast, $rawValue),
            default => null,
        };
    }

    private static function viaForeignKeyConvention(string $modelClass, string $column, mixed $rawValue): ?string
    {
        if (! str_ends_with($column, '_id') || ! class_exists($modelClass)) {
            return null;
        }

        $relation = Str::camel(Str::beforeLast($column, '_id'));

        if (! method_exists($modelClass, $relation)) {
            return null;
        }

        $instance = new $modelClass;
        $relationInstance = $instance->{$relation}();

        if (! $relationInstance instanceof BelongsTo) {
            return null;
        }

        // Deliberately the plain (default-scoped) query, not ->withTrashed()
        // — $relatedClass is a runtime string, so PHPStan can't know
        // statically whether it uses SoftDeletes to offer that method.
        // A soft-deleted related row falls through to the same
        // "(deleted)" label as a hard-deleted one below, which is a
        // reasonable reading either way.
        $relatedClass = $relationInstance->getRelated()::class;
        $related = $relatedClass::query()->where($relationInstance->getOwnerKeyName(), $rawValue)->first();

        return $related === null
            ? "#{$rawValue} (deleted)"
            : AuditSubjectLabel::for($related);
    }

    private static function viaScalar(mixed $rawValue): string
    {
        if (is_bool($rawValue)) {
            return $rawValue ? 'Yes' : 'No';
        }

        return (string) $rawValue;
    }

    private static function castFor(string $modelClass, string $column): ?string
    {
        if (! class_exists($modelClass) || ! is_subclass_of($modelClass, EloquentModel::class)) {
            return null;
        }

        return (new $modelClass)->getCasts()[$column] ?? null;
    }

    private static function enumLabel(string $enumClass, mixed $rawValue): string
    {
        try {
            /** @var BackedEnum $case */
            $case = $enumClass::from($rawValue);
        } catch (ValueError) {
            return (string) $rawValue;
        }

        return method_exists($case, 'label') ? $case->label() : $case->name;
    }

    /**
     * @return array<string, callable>
     */
    private static function modelResolvers(string $modelClass): array
    {
        if (! property_exists($modelClass, 'auditResolvers')) {
            return [];
        }

        try {
            $reflection = new ReflectionProperty($modelClass, 'auditResolvers');
        } catch (ReflectionException) {
            return [];
        }

        if (! $reflection->isStatic()) {
            return [];
        }

        $value = $reflection->getValue();

        return is_array($value) ? $value : [];
    }
}
