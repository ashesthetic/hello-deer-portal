<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Exceptions\RoleAssignmentException;

/**
 * The only sanctioned way to change a user's role — enforces every
 * safety rail server-side (not just hidden in the UI). See
 * .claude/rules/authorization.md.
 *
 * Doesn't write to the audit trail directly — User carries
 * #[Audited(AuditTier::Operational)], so the global eloquent.* listener
 * (Modules\Core\Listeners\AuditEloquentEvents) already captures the
 * `role` attribute change from $target->save() below as an ordinary
 * `updated` event. A second, manual audit call here would either
 * duplicate that row or need bespoke suppression logic — exactly the
 * kind of per-model special-casing the auditing system exists to avoid.
 * Password rehashes are masked, not skipped, by the redaction config
 * (Modules\Core\config\audit.php) rather than by avoiding auditing User
 * altogether.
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

        $target->role = $newRole;
        $target->save();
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
