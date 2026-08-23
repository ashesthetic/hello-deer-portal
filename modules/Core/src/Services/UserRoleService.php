<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Exceptions\RoleAssignmentException;
use Modules\Core\Models\Audit;

/**
 * The only sanctioned way to change a user's role — enforces every
 * safety rail server-side (not just hidden in the UI) and writes the
 * change to the audit trail. See .claude/rules/authorization.md.
 *
 * Reuses Modules\Core\Models\Audit::record() directly rather than
 * putting the full Auditable trait on User — that trait would audit
 * every attribute change (including a password rehash); only role
 * transitions should be audited here.
 */
final class UserRoleService extends Service
{
    public function changeRole(User $actor, User $target, Role $newRole): void
    {
        if ($actor->is($target)) {
            throw new RoleAssignmentException('You cannot change your own role.');
        }

        if (! in_array($newRole, Role::assignableBy($actor->role), true)) {
            throw new RoleAssignmentException("You cannot grant the [{$newRole->value}] role.");
        }

        if ($target->role === Role::SuperAdmin && $newRole !== Role::SuperAdmin && self::isLastSuperAdmin($target)) {
            throw new RoleAssignmentException('Cannot demote the last super admin.');
        }

        $old = $target->role;

        $target->role = $newRole;
        $target->save();

        Audit::record($target, 'role_changed', ['role' => $old->value], ['role' => $newRole->value]);
    }

    /**
     * True if $user is a super_admin and no other super_admin exists —
     * used both by changeRole() above and by User's own `deleting`
     * guard, so hard-deleting the last super admin is blocked regardless
     * of call site.
     */
    public static function isLastSuperAdmin(User $user): bool
    {
        if ($user->role !== Role::SuperAdmin) {
            return false;
        }

        return User::query()->where('role', Role::SuperAdmin)->count() <= 1;
    }
}
