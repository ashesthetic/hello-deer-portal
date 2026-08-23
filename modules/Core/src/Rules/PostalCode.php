<?php

declare(strict_types=1);

namespace Modules\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Core\Enums\Country;

/**
 * Validates a postal code against the *sibling* country field on the
 * same request — Canadian `A1A 1A1` or US 5-/9-digit ZIP, never both
 * accepted regardless of which country is selected. This is what stops
 * a US ZIP passing validation under country=Canada even if a client-side
 * bug (or a crafted request) let it through.
 *
 * Two address blocks on the same form (employee + emergency contact)
 * means the country field's name varies — pass it explicitly:
 *
 *     'postal_code' => ['required', new PostalCode('country')],
 *     'ec_postal_code' => ['required', new PostalCode('ec_country')],
 */
final class PostalCode implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(private readonly string $countryField = 'country') {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            $fail('The :attribute is required.');

            return;
        }

        $countryValue = $this->data[$this->countryField] ?? null;
        $country = is_string($countryValue) ? Country::tryFrom($countryValue) : null;

        if ($country === null) {
            // The country field's own rule reports the missing/invalid
            // country — this rule just can't validate a postal code
            // against an unknown format, so it fails safe rather than
            // guessing.
            $fail('The :attribute could not be validated without a valid country.');

            return;
        }

        $normalized = trim($value);

        $valid = match ($country) {
            Country::Canada => (bool) preg_match('/^[A-Za-z]\d[A-Za-z][ -]?\d[A-Za-z]\d$/', $normalized),
            Country::UnitedStates => (bool) preg_match('/^\d{5}(-\d{4})?$/', $normalized),
        };

        if (! $valid) {
            $fail(match ($country) {
                Country::Canada => 'The :attribute must be a valid Canadian postal code (e.g. A1A 1A1).',
                Country::UnitedStates => 'The :attribute must be a valid US ZIP code (e.g. 12345 or 12345-6789).',
            });
        }
    }
}
