<?php

declare(strict_types=1);

namespace Modules\Users\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Structural SIN validation only — 9 digits, valid Luhn check digit.
 * Does **not** check the "SIN starting with 9 requires a status expiry
 * date" rule — that's cross-field (reads status_expiry_date too), so it
 * lives in the form request's withValidator(), alongside the identical
 * Work Permit / Study Permit expiry requirement
 * (StatusInCanada::requiresStatusExpiry()).
 */
final class Sin implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^\d{9}$/', $value)) {
            $fail('The :attribute must be exactly 9 digits.');

            return;
        }

        if (! self::passesLuhn($value)) {
            $fail('The :attribute is not a valid SIN (check digit failed).');
        }
    }

    public static function passesLuhn(string $nineDigits): bool
    {
        $sum = 0;

        foreach (str_split($nineDigits) as $index => $digit) {
            $digit = (int) $digit;

            // Every second digit from the left (index 1, 3, 5, 7 — 0-based)
            // is doubled, per the standard Luhn algorithm SIN validation
            // uses; a doubled value over 9 has its digits summed (equivalent
            // to subtracting 9).
            if ($index % 2 === 1) {
                $digit *= 2;

                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
        }

        return $sum % 10 === 0;
    }

    /**
     * A SIN beginning with 9 indicates a temporary resident — status
     * Modules\Users\Http\Requests\Concerns\ValidatesEmploymentSection
     * checks this to require a status expiry date.
     */
    public static function indicatesTemporaryResident(string $nineDigits): bool
    {
        return str_starts_with($nineDigits, '9');
    }
}
