<?php

declare(strict_types=1);

namespace Modules\Core\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\Role;

/**
 * Validates a role-change payload against every role the authenticated
 * actor is allowed to grant (Role::assignableBy()) — the HTTP-facing
 * half of the safety rails; Modules\Core\Services\UserRoleService is the
 * server-side backstop against any call that bypasses this request
 * entirely. Not wired to any route yet — a Users module doesn't exist
 * (see CLAUDE.md's "Out of scope right now"). Reusable once it does.
 */
final class ChangeUserRoleRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $actor */
        $actor = $this->user();

        $assignable = array_map(
            static fn (Role $role): string => $role->value,
            Role::assignableBy($actor->role),
        );

        return [
            'role' => ['required', 'string', Rule::in($assignable)],
        ];
    }
}
