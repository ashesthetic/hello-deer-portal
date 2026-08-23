<?php

declare(strict_types=1);

namespace Modules\Users\Http\Requests;

use Modules\Core\Http\Requests\FormRequest;

/**
 * Backs the delete confirmation modal — a reason is always required
 * (not just for Financial-tier models, which is all `deleteWithReason()`
 * itself enforces; `User` is Operational tier, so nothing forces this at
 * the model layer, but CLAUDE.md's Phase 2 spec wants it unconditionally
 * for this specific screen). Every other record-level rule (self-delete,
 * last super admin, admin-vs-super-admin subject) is UserPolicy's job,
 * checked via $this->authorize() in the controller before this request
 * is even validated — not duplicated here.
 */
final class DeleteUserRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
