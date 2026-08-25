<?php

declare(strict_types=1);

namespace Modules\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;
use Modules\Core\Support\AppDate;

/**
 * Validates that a field is a date (or date-time) in one of
 * AppDate's display formats, or ISO. Only validates — it does not
 * normalize the request value; a controller/form request calls
 * AppDate::parse() itself on the already-validated input to get the
 * CarbonImmutable instant to store.
 */
final class AlbertaDate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            $fail('The :attribute must be a valid date.');

            return;
        }

        try {
            AppDate::parse($value);
        } catch (InvalidArgumentException) {
            $fail('The :attribute must be a valid date.');
        }
    }
}
