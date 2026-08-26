<?php

declare(strict_types=1);

namespace Modules\Core\Casts;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A plain calendar-date column with no business-day derivation (see
 * BusinessDateCast for the one that has that) — explicitly serializes
 * to/from 'Y-m-d' on both read and write.
 *
 * Exists because Laravel's own built-in 'date' cast does NOT do this:
 * on write, HasAttributes::setAttribute() always calls fromDateTime(),
 * which formats through getDateFormat() — the connection's full
 * datetime format ('Y-m-d H:i:s') — regardless of the cast name or any
 * 'date:Y-m-d' format modifier (that modifier only affects the read
 * side, asDate()'s output format). A real MySQL DATE column silently
 * truncates the extra 'H:i:s' on insert, hiding the mismatch; SQLite
 * (this app's test connection) stores the full string verbatim instead,
 * so any later exact-string lookup against a plain 'Y-m-d' value
 * (`Model::query()->where('some_date', '2026-08-24')`) silently fails
 * to match on SQLite while working by accident on MySQL. This cast
 * makes the stored value 'Y-m-d' unconditionally, on every connection.
 *
 * @implements CastsAttributes<CarbonImmutable|null, DateTimeInterface|string|null>
 */
final class PlainDateCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::createFromFormat('!Y-m-d', (string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->format('Y-m-d');
        }

        return CarbonImmutable::parse((string) $value)->format('Y-m-d');
    }
}
