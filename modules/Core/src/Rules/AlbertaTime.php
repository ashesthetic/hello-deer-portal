<?php

declare(strict_types=1);

namespace Modules\Core\Rules;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates a time-only field (e.g. a shift start time) against
 * AppDate's time/timeWithSeconds/time24 formats. Not covered by
 * AlbertaDate/AppDate::parse() — every parse() candidate includes a
 * date component. Reuses config('core.formats') directly rather than
 * re-hardcoding the patterns, to stay single-source-of-truth with the
 * display catalogue.
 */
final class AlbertaTime implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            $fail('The :attribute must be a valid time.');

            return;
        }

        $trimmed = trim($value);

        foreach (['time', 'timeWithSeconds', 'time24'] as $key) {
            $pattern = config("core.formats.{$key}");

            if (! is_string($pattern)) {
                continue;
            }

            try {
                $parsed = CarbonImmutable::createFromFormat('!'.$pattern, $trimmed);
            } catch (InvalidFormatException) {
                continue;
            }

            if ($parsed !== null && strcasecmp($parsed->format($pattern), $trimmed) === 0) {
                return;
            }
        }

        $fail('The :attribute must be a valid time.');
    }
}
