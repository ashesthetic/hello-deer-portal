<?php

declare(strict_types=1);

namespace Modules\Demo\Policies;

use App\Models\User;
use Modules\Demo\Models\DemoExpense;

/**
 * A trashed expense is read-only — no edit, no re-delete, restore only —
 * enforced here, not merely hidden in the UI. See
 * .claude/rules/soft-deletes.md.
 */
final class DemoExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, DemoExpense $demoExpense): bool
    {
        return true;
    }

    public function delete(User $user, DemoExpense $demoExpense): bool
    {
        return $user->can('demo.delete-expense') && ! $demoExpense->trashed();
    }

    public function restore(User $user, DemoExpense $demoExpense): bool
    {
        return $user->can('view-deleted-records');
    }
}
