<?php

declare(strict_types=1);

namespace Modules\Employee\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Validates that a 'Y-m-d' date string is a Monday — the form-request
 * half of guaranteeing week_start_date is always a Monday (see
 * Modules\Employee\Models\Schedule's own saving() guard for the
 * model-layer half). Never build week_start_date by hand; both halves
 * exist so a mistake fails loudly regardless of which path produced it.
 */
final class MondayDate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The :attribute must be a date.');

            return;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            $fail('The :attribute must be a valid date.');

            return;
        }

        if ($date->format('Y-m-d') !== $value) {
            $fail('The :attribute must be a valid date.');

            return;
        }

        if ($date->dayOfWeekIso !== 1) {
            $fail('The :attribute must be a Monday.');
        }
    }
}
