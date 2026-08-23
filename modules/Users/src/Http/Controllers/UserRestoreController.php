<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Modules\Core\Http\Controllers\Controller;

/**
 * Super-admin only (UserPolicy::restore(), which checks
 * 'view-deleted-records' — same ability the deleted-records visibility
 * toggle itself is gated on). Always resolves against withTrashed()
 * directly, not withDeletedIfRequested() — restoring a record is its
 * own explicit, ability-gated action, independent of whether the
 * browsing flag happens to be active for this particular request. See
 * .claude/rules/soft-deletes.md.
 */
final class UserRestoreController extends Controller
{
    public function __invoke(int $user): RedirectResponse
    {
        $subject = User::query()->withTrashed()->findOrFail($user);

        $this->authorize('restore', $subject);

        $subject->restore();

        return redirect()->route('users.index')->with('success', 'User restored.');
    }
}
