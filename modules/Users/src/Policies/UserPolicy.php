<?php

declare(strict_types=1);

namespace Modules\Users\Policies;

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Core\Services\UserRoleService;

/**
 * The floor — "only Admin+ reaches any Users route at all" — is enforced
 * by `EnsureMinimumRole` (`UsersServiceProvider::$minimumRole = Role::Admin`),
 * not here; Manager/Staff never reach a controller action for this
 * policy to even be consulted. What this policy owns is entirely
 * record-level: is the *subject* a super admin, is the actor the
 * subject, is the subject the last super admin. See
 * docs/adr/0006-users-and-employee-confidential.md and the table in
 * CLAUDE.md's Phase 2 spec for the full actor×subject matrix.
 *
 * Role *assignment* (can $actor grant super_admin?) is deliberately not
 * a policy method here — it continues to use the existing
 * `Role::assignableBy()` / `UserRoleService` logic per
 * .claude/rules/authorization.md, consulted directly by the form
 * request/controller, not duplicated into a second mechanism.
 */
final class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, User $subject): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return true;
    }

    /**
     * An admin viewing/editing a super admin gets a read-only record —
     * no edit route, no edit button. A super admin may edit anyone,
     * including another super admin.
     */
    public function update(User $actor, User $subject): bool
    {
        return $this->canActOnSubject($actor, $subject);
    }

    /**
     * Nobody deletes themselves. An admin may never delete a super
     * admin. Nobody — including a super admin — may delete the last
     * remaining super admin (UserRoleService::isLastSuperAdmin() is also
     * enforced at the model layer as a second backstop, see User::booted()).
     */
    public function delete(User $actor, User $subject): bool
    {
        if ($actor->is($subject)) {
            return false;
        }

        if (UserRoleService::isLastSuperAdmin($subject)) {
            return false;
        }

        return $this->canActOnSubject($actor, $subject);
    }

    /**
     * Restoring a soft-deleted user is super_admin-only, same as every
     * other model's restore action (`view-deleted-records`) — an admin
     * never sees the deleted-records toggle in the first place, so this
     * is mostly a server-side backstop against a crafted request.
     */
    public function restore(User $actor, User $subject): bool
    {
        if (! $actor->can('view-deleted-records')) {
            return false;
        }

        return $this->canActOnSubject($actor, $subject);
    }

    /**
     * The one record-level rule shared by update/delete/restore: an
     * admin can act on anyone except a super admin; a super admin can
     * act on anyone.
     */
    private function canActOnSubject(User $actor, User $subject): bool
    {
        if ($subject->role === Role::SuperAdmin && $actor->role !== Role::SuperAdmin) {
            return false;
        }

        return true;
    }
}
