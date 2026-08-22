<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use Illuminate\Support\Facades\Auth;
use Modules\Core\Contracts\CurrentStore;

/**
 * Default CurrentStore implementation: the authenticated user's assigned
 * store, falling back to config('core.default_store_id') — today that's
 * always the single seeded store, but every business table already
 * carries store_id, so a second store never requires a schema change,
 * only a smarter resolver here.
 */
final class CurrentStoreResolver implements CurrentStore
{
    public function id(): int
    {
        $user = Auth::user();

        if ($user !== null && isset($user->store_id)) {
            return (int) $user->store_id;
        }

        return (int) config('core.default_store_id', 1);
    }
}
