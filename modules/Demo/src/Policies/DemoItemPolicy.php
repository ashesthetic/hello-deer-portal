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
     * Only manager+ can delete — even in a throwaway demo, deletion is
     * the one action worth showing an ability check on. See
     * modules/Demo/config/demo.php for the 'demo.delete-item' ability.
     */
    public function delete(User $user, DemoItem $demoItem): bool
    {
        return $user->can('demo.delete-item');
    }
}
