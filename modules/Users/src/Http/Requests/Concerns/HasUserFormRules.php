<?php

declare(strict_types=1);

namespace Modules\Users\Http\Requests\Concerns;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Core\Enums\Country;
use Modules\Core\Enums\Role;
use Modules\Core\Rules\AlbertaDate;
use Modules\Core\Rules\PostalCode;
use Modules\Core\Rules\UniqueActive;
use Modules\Core\Support\AppDate;
use Modules\Core\Support\Format;
use Modules\Users\Enums\EmploymentStatus;
use Modules\Users\Enums\Province;
use Modules\Users\Enums\Relationship;
use Modules\Users\Enums\StatusInCanada;
use Modules\Users\Rules\Sin;
use Throwable;

/**
 * Shared between StoreUserRequest and UpdateUserRequest — one form
 * partial serves both (per CLAUDE.md's Phase 2 spec), so the two
 * requests' rule sets are identical except email uniqueness (ignore the
 * subject on update) and password (required on create, optional on
 * update). Everything else, including the cross-field checks
 * withValidator() needs (min age, SIN-implies-expiry, role
 * assignability, province-matches-country), lives here once.
 */
trait HasUserFormRules
{
    /**
     * @return array<string, mixed>
     */
    protected function userRules(?int $ignoreUserId): array
    {
        return [
            // Identity
            'full_legal_name' => ['required', 'string', 'max:255'],
            'preferred_name' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['required', new AlbertaDate],

            // Contact & address
            'street_address' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:20', new PostalCode('country')],
            'province' => ['required', 'string', 'max:2'],
            'country' => ['required', Rule::enum(Country::class)],
            'phone' => ['required', 'string'],
            'alternate_phone' => ['nullable', 'string'],

            // Emergency contact — identical shape, ec_ prefixed
            'ec_name' => ['required', 'string', 'max:255'],
            'ec_relationship' => ['required', Rule::enum(Relationship::class)],
            'ec_street_address' => ['required', 'string', 'max:255'],
            'ec_postal_code' => ['required', 'string', 'max:20', new PostalCode('ec_country')],
            'ec_province' => ['required', 'string', 'max:2'],
            'ec_country' => ['required', Rule::enum(Country::class)],
            'ec_phone' => ['required', 'string'],
            'ec_alternate_phone' => ['nullable', 'string'],

            // Work authorization (-> employee_confidential). sin_number
            // is deliberately NOT here — required on create, optional on
            // update (blank means "keep the current number", the same
            // pattern as password) — each concrete request adds it.
            'status_in_canada' => ['required', Rule::enum(StatusInCanada::class)],
            'status_expiry_date' => ['nullable', new AlbertaDate],

            // Employment
            'position' => ['required', 'string', Rule::in(config('users.positions', []))],
            'team_id' => ['nullable', 'integer', Rule::exists('teams', 'id')->whereNull('deleted_at')],
            'hire_date' => ['required', new AlbertaDate],
            // Dollars, e.g. "18.50" — parsed exactly by MoneyCast when
            // assigned to hourly_wage_cents, same pattern as Demo's
            // unit_price (see StoreDemoItemRequest).
            'hourly_wage' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::enum(EmploymentStatus::class)],

            // Role — the floor check (assignable at all) is cross-field
            // (needs the acting user), so it's in withValidator() below.
            'role' => ['required', Rule::enum(Role::class)],

            // Files — private disk only, never public. See
            // Modules\Users\Http\Controllers\UserDocumentController.
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048', 'dimensions:min_width=100,min_height=100'],
            'id_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'work_permit_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],

            'email' => ['required', 'email', 'max:255', UniqueActive::rule('users', 'email', $ignoreUserId)],
        ];
    }

    /**
     * Cross-field rules that need more than one attribute (or the
     * authenticated actor) at once — not expressible as a plain rule
     * array entry.
     */
    protected function withUserValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $data = $validator->getData();

            $this->validateMinimumAge($validator, $data);
            $this->validateProvinceMatchesCountry($validator, $data, 'province', 'country');
            $this->validateProvinceMatchesCountry($validator, $data, 'ec_province', 'ec_country');
            $this->validateStatusExpiryRequired($validator, $data);
            $this->validateRoleAssignable($validator, $data);
            $this->validatePhoneDigitCount($validator, $data, 'phone');
            $this->validatePhoneDigitCount($validator, $data, 'alternate_phone');
            $this->validatePhoneDigitCount($validator, $data, 'ec_phone');
            $this->validatePhoneDigitCount($validator, $data, 'ec_alternate_phone');
        });
    }

    /**
     * Loose on input format (spaces/dashes/parens are all fine) — what's
     * actually enforced is that after Format::normalizePhone() strips
     * punctuation, exactly 10 or 11 digits remain, matching what
     * Format::displayPhone() expects to format back. Presence
     * (required vs nullable) is already covered by the base rule array.
     */
    private function validatePhoneDigitCount(Validator $validator, array $data, string $field): void
    {
        $raw = $data[$field] ?? null;

        if (! is_string($raw) || trim($raw) === '') {
            return; // required/nullable already covers presence
        }

        $digits = Format::normalizePhone($raw);
        $length = $digits === null ? 0 : strlen($digits);

        if ($length !== 10 && $length !== 11) {
            $validator->errors()->add($field, 'The '.str_replace('_', ' ', $field).' must be a valid 10-digit phone number.');
        }
    }

    private function validateMinimumAge(Validator $validator, array $data): void
    {
        $dob = $data['date_of_birth'] ?? null;

        if (! is_string($dob) || trim($dob) === '') {
            return;
        }

        try {
            $parsed = AppDate::parse($dob);
        } catch (Throwable) {
            return; // AlbertaDate rule already reports the format error
        }

        if ($parsed->diffInYears(AppDate::now()) < 14) {
            $validator->errors()->add('date_of_birth', 'The employee must be at least 14 years old.');
        }
    }

    private function validateProvinceMatchesCountry(Validator $validator, array $data, string $provinceField, string $countryField): void
    {
        $countryValue = $data[$countryField] ?? null;
        $province = $data[$provinceField] ?? null;

        $country = is_string($countryValue) ? Country::tryFrom($countryValue) : null;

        if ($country === null || ! is_string($province) || $province === '') {
            return;
        }

        if (! Province::isValidForCountry($province, $country)) {
            $validator->errors()->add($provinceField, "The {$provinceField} is not valid for the selected country.");
        }
    }

    private function validateStatusExpiryRequired(Validator $validator, array $data): void
    {
        $statusValue = $data['status_in_canada'] ?? null;
        $sin = $data['sin_number'] ?? null;
        $expiry = $data['status_expiry_date'] ?? null;

        $status = is_string($statusValue) ? StatusInCanada::tryFrom($statusValue) : null;

        $expiryRequired = ($status?->requiresStatusExpiry() ?? false)
            || (is_string($sin) && preg_match('/^\d{9}$/', $sin) === 1 && Sin::indicatesTemporaryResident($sin));

        if ($expiryRequired && (! is_string($expiry) || trim($expiry) === '')) {
            $validator->errors()->add('status_expiry_date', 'A status expiry date is required for this work-authorization status or SIN.');
        }
    }

    private function validateRoleAssignable(Validator $validator, array $data): void
    {
        $roleValue = $data['role'] ?? null;
        $role = is_string($roleValue) ? Role::tryFrom($roleValue) : null;
        $actor = $this->user();

        if ($role === null || $actor === null) {
            return;
        }

        if (! in_array($role, Role::assignableBy($actor->role), true)) {
            $validator->errors()->add('role', "You cannot assign the [{$role->label()}] role.");
        }
    }
}
