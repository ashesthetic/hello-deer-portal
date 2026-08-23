<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers;

use Illuminate\Contracts\View\View;
use Modules\Core\Support\MenuRegistry;

/**
 * A generic children-listing page for a second-level menu section —
 * what a mobile tap on a parent nav item (Entry, say) opens instead of a
 * hover dropdown, which doesn't exist on touch. Reads only MenuRegistry
 * (Core-owned labels/route-names/icons/abilities), never another
 * module's models, so this needs zero per-module code and doesn't
 * violate module boundaries — see docs/adr/0001-module-boundaries.md.
 */
final class MenuController extends Controller
{
    public function show(string $key): View
    {
        $tree = MenuRegistry::forUser(auth()->user());

        $item = collect($tree)->firstWhere('key', $key);

        abort_if($item === null || $item['children'] === [], 404);

        return view('core::menu.show', ['item' => $item]);
    }
}
