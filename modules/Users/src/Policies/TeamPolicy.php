<?php

declare(strict_types=1);

namespace Modules\Users\Policies;

use App\Models\User;
use Modules\Users\Models\Team;

/**
 * Full CRUD, no record-level nuance — every check is the single
 * `manage-teams` ability (Manager+, config/abilities.php).
 */
final class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-teams');
    }

    public function view(User $user, Team $team): bool
    {
        return $user->can('manage-teams');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-teams');
    }

    public function update(User $user, Team $team): bool
    {
        return $user->can('manage-teams');
    }

    public function delete(User $user, Team $team): bool
    {
        return $user->can('manage-teams');
    }
}
