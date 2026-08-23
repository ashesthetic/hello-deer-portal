<?php

declare(strict_types=1);

namespace Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Core\Enums\Role;
use Symfony\Component\HttpFoundation\Response;

/**
 * Coarse route-group gating by role floor — registered as the 'role.min'
 * middleware alias by CoreServiceProvider. A module gates its whole
 * route group with one line instead: `protected ?Role $minimumRole =
 * Role::Manager;` on its own ServiceProvider (see
 * Modules\Core\Support\ModuleServiceProvider). For a single specific
 * ability on one route, use the standard ->middleware('can:ability')
 * instead. See .claude/rules/authorization.md.
 */
final class EnsureMinimumRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        // Role::from() throws a loud ValueError on a typo'd role name in
        // the route definition — a silent pass-everyone is worse than a
        // 500 at dev time.
        $minimum = Role::from($role);

        abort_unless($request->user()?->hasAtLeast($minimum) ?? false, 403);

        return $next($request);
    }
}
