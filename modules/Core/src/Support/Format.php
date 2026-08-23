<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Modules\Core\Enums\Country;

/**
 * Small, stateless string-normalization/display helpers shared across
 * modules — phone numbers and postal codes today (first added for the
 * Users module's contact/emergency-contact blocks), anything else
 * cross-cutting and non-date/non-money later. Not the place for a
 * one-off, single-caller formatter — this is for helpers more than one
 * module (or more than one field on the same form) needs.
 */
final class Format
{
    /**
     * Strips everything but digits — what's actually stored. Never store
     * a phone number with its punctuation; format it back on display.
     */
    public static function normalizePhone(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);

        return $digits === '' ? null : $digits;
    }

    /**
     * `(403) 555-1234` for a 10-digit CA/US number, `+<country> (403) 555-1234`
     * for an 11-digit number with a leading country code. Anything else
     * (an unusual length, already-null) is returned as-is/null rather
     * than mangled — display formatting should never throw on a
     * legitimately odd stored value.
     */
    public static function displayPhone(?string $digits): ?string
    {
        if ($digits === null || $digits === '') {
            return null;
        }

        if (strlen($digits) === 10) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6));
        }

        if (strlen($digits) === 11) {
            return sprintf('+%s (%s) %s-%s', substr($digits, 0, 1), substr($digits, 1, 3), substr($digits, 4, 3), substr($digits, 7));
        }

        return $digits;
    }

    /**
     * Canadian `A1A 1A1` (uppercased, single space) or US 5-digit /
     * ZIP+4 `12345`/`12345-6789` (digits + optional dash kept as typed).
     * Doesn't validate — Modules\Core\Rules\PostalCode does that; this
     * just normalizes what's about to be stored. Returns the trimmed
     * input unchanged for an unrecognized $country (validation is what
     * actually rejects that case).
     */
    public static function normalizePostalCode(?string $raw, Country $country): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $trimmed = trim($raw);

        return match ($country) {
            // Strip all whitespace first, then re-insert exactly one
            // space after the 3rd character for a standard 6-character
            // code — "t2n1n4" and "t2n 1n4" both normalize to
            // "T2N 1N4", not just whichever spacing was typed.
            Country::Canada => self::normalizeCanadianPostalCode($trimmed),
            Country::UnitedStates => $trimmed,
        };
    }

    /**
     * Uppercases and collapses to `A1A 1A1` regardless of how the space
     * (if any) was typed. Only re-inserts the space for a code that's
     * exactly 6 characters once whitespace is stripped — anything else
     * (already malformed) is returned uppercased-but-unspaced, so
     * Modules\Core\Rules\PostalCode's regex is what actually rejects it,
     * not this best-effort normalizer.
     */
    private static function normalizeCanadianPostalCode(string $trimmed): string
    {
        $stripped = strtoupper(preg_replace('/\s+/', '', $trimmed) ?? $trimmed);

        if (strlen($stripped) === 6) {
            return substr($stripped, 0, 3).' '.substr($stripped, 3);
        }

        return $stripped;
    }
}
