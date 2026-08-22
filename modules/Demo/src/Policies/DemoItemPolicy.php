<?php

declare(strict_types=1);

namespace Modules\Demo\Policies;

use App\Models\User;
use Modules\Demo\Models\DemoItem;

final class DemoItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, DemoItem $demoItem): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, DemoItem $demoItem): bool
    {
        return true;
    }

    /**
     * Only owner/manager can delete — even in a throwaway demo, deletion
     * is the one action worth showing a role check on.
     */
    public function delete(User $user, DemoItem $demoItem): bool
    {
        return $user->hasAnyRole(['owner', 'manager']);
    }
}
