<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Core\Enums\Country;
use Modules\Core\Services\Service;
use Modules\Core\Support\Format;
use Modules\Users\Models\EmployeeConfidential;

/**
 * Creates/updates both `users` and `employee_confidential` in one
 * `DB::transaction()` — a user can't exist without employee data and
 * vice versa (see docs/adr/0006-users-and-employee-confidential.md).
 * Both rows land under one audit correlation ID for free: `StampCorrelationId`
 * middleware already stamps exactly one per HTTP request, and both writes
 * happen within the same request/transaction — nothing extra to wire.
 *
 * @phpstan-type UserData array{
 *     email: string, password?: string|null, role: string, status: string,
 *     full_legal_name: string, preferred_name: string|null, date_of_birth: string,
 *     street_address: string, postal_code: string, province: string, country: string,
 *     phone: string, alternate_phone: string|null,
 *     ec_name: string, ec_relationship: string, ec_street_address: string,
 *     ec_postal_code: string, ec_province: string, ec_country: string,
 *     ec_phone: string, ec_alternate_phone: string|null,
 *     position: string, team_id: int|null, hire_date: string,
 *     status_in_canada: string, sin_number: string, status_expiry_date: string|null,
 *     hourly_wage: string|float,
 *     photo?: UploadedFile|null, id_file?: UploadedFile|null, work_permit_file?: UploadedFile|null,
 * }
 */
final class UserService extends Service
{
    /**
     * @param  UserData  $data
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                ...$this->userAttributes($data),
                'password' => $data['password'],
            ]);

            EmployeeConfidential::query()->create([
                ...$this->confidentialAttributes($data),
                'user_id' => $user->id,
            ]);

            $this->storeFiles($user, $data);

            return $user->fresh(['employeeConfidential']);
        });
    }

    /**
     * @param  UserData  $data
     */
    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $attributes = $this->userAttributes($data);

            // Blank password on edit means "don't change it" — enforced
            // here, not the form request, since the request has no way
            // to distinguish "field omitted" from "field cleared" once
            // it's already merged into $data by the controller.
            if (! empty($data['password'])) {
                $attributes['password'] = $data['password'];
            }

            $user->update($attributes);

            $confidential = $user->employeeConfidential ?? new EmployeeConfidential(['user_id' => $user->id]);
            $confidential->fill($this->confidentialAttributes($data));
            $confidential->save();

            $this->storeFiles($user, $data);

            return $user->fresh(['employeeConfidential']);
        });
    }

    /**
     * Soft-deletes the user (and, via User::$cascadeDeletes, their
     * confidential row) — never a hard delete, and always with a reason
     * on the audit row, per CLAUDE.md's Phase 2 spec, even though
     * `User` being Operational tier (not Financial) means
     * `deleteWithReason()` itself wouldn't otherwise require one.
     */
    public function delete(User $user, string $reason): void
    {
        $user->deleteWithReason($reason);
    }

    /**
     * @param  UserData  $data
     * @return array<string, mixed>
     */
    private function userAttributes(array $data): array
    {
        $displayName = $data['preferred_name'] ?: $data['full_legal_name'];

        return [
            // `name` (Laravel's original column) stays in sync as a
            // denormalized convenience for the handful of call sites
            // that still read it directly (e.g. the dashboard's "Signed
            // in as..."); User::displayName() is the real source of
            // truth for anything new.
            'name' => $displayName,
            'email' => $data['email'],
            'role' => $data['role'],
            'status' => $data['status'],
            'full_legal_name' => $data['full_legal_name'],
            'preferred_name' => $data['preferred_name'],
            'date_of_birth' => $data['date_of_birth'],
            'street_address' => $data['street_address'],
            'postal_code' => Format::normalizePostalCode($data['postal_code'], Country::from($data['country'])),
            'province' => $data['province'],
            'country' => $data['country'],
            'phone' => Format::normalizePhone($data['phone']),
            'alternate_phone' => Format::normalizePhone($data['alternate_phone'] ?? null),
            'ec_name' => $data['ec_name'],
            'ec_relationship' => $data['ec_relationship'],
            'ec_street_address' => $data['ec_street_address'],
            'ec_postal_code' => Format::normalizePostalCode($data['ec_postal_code'], Country::from($data['ec_country'])),
            'ec_province' => $data['ec_province'],
            'ec_country' => $data['ec_country'],
            'ec_phone' => Format::normalizePhone($data['ec_phone']),
            'ec_alternate_phone' => Format::normalizePhone($data['ec_alternate_phone'] ?? null),
            'position' => $data['position'],
            'team_id' => $data['team_id'] ?? null,
            'hire_date' => $data['hire_date'],
        ];
    }

    /**
     * @param  UserData  $data
     * @return array<string, mixed>
     */
    private function confidentialAttributes(array $data): array
    {
        $attributes = [
            'status_in_canada' => $data['status_in_canada'],
            'status_expiry_date' => $data['status_expiry_date'] ?? null,
            // Dollars in, cents out — MoneyCast::set() does the exact
            // (non-float) conversion on assignment.
            'hourly_wage_cents' => $data['hourly_wage'],
        ];

        // A blank sin_number means "keep the current one" (update()
        // only — create() always has one, StoreUserRequest requires it)
        // — omitted entirely, never overwritten with an empty value.
        if (! empty($data['sin_number'])) {
            $attributes['sin_number'] = $data['sin_number'];
        }

        return $attributes;
    }

    /**
     * @param  UserData  $data
     */
    private function storeFiles(User $user, array $data): void
    {
        if (! empty($data['photo'])) {
            $user->update(['photo_path' => $this->storePrivateFile($data['photo'], 'photos')]);
        }

        $confidential = $user->employeeConfidential;

        if ($confidential === null) {
            return;
        }

        $updates = [];

        if (! empty($data['id_file'])) {
            $updates['id_file_path'] = $this->storePrivateFile($data['id_file'], 'id-documents');
            $updates['id_file_original_name'] = $data['id_file']->getClientOriginalName();
        }

        if (! empty($data['work_permit_file'])) {
            $updates['work_permit_file_path'] = $this->storePrivateFile($data['work_permit_file'], 'work-permits');
            $updates['work_permit_file_original_name'] = $data['work_permit_file']->getClientOriginalName();
        }

        if ($updates !== []) {
            $confidential->update($updates);
        }
    }

    /**
     * Private disk only (config('filesystems.disks.local'), which is
     * storage_path('app/private') — never public/, never storage:link'd).
     * A random filename, not the original — the original name is kept
     * separately (id_file_original_name/work_permit_file_original_name)
     * for display, never used as the actual stored path.
     */
    private function storePrivateFile(UploadedFile $file, string $subdirectory): string
    {
        $filename = Str::uuid()->toString().'.'.$file->getClientOriginalExtension();

        return $file->storeAs("employees/{$subdirectory}", $filename, 'local');
    }
}
