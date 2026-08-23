# Utilities

Hand-maintained index of reusable, cross-cutting utilities. (No
`php artisan utils:index` generator exists yet in this repo — this file
is maintained by hand until one does.)

## Roles and abilities (`Modules\Core\Enums\Role`)

- `Role::level()` / `Role::label()` / `Role::atLeast()` — the role
  hierarchy: `staff` (10) < `manager` (20) < `admin` (30) <
  `super_admin` (40).
- `Role::assignableBy(Role $actor): array<int, Role>` — static; every
  role `$actor` may grant.
- `Role::color()` / `Role::badge()` — UI color + full Tailwind class
  triplet for `<x-role-badge>`.
- `config('abilities')` — ability-name => minimum `Role` map, extended
  per-module via that module's own `config/{module}.php` `'abilities'`
  key. Registered as Gates by `CoreServiceProvider`.
- `EnsureMinimumRole` middleware, alias `role.min:{role}` — gate a whole
  route or group by role floor. A module gates its whole route group by
  setting `protected ?Role $minimumRole = Role::Manager;` on its own
  `ServiceProvider`.
- `Modules\Core\Services\UserRoleService::changeRole()` — the only
  sanctioned way to change a user's role; enforces every safety rail
  (no self-demotion, can't demote/delete the last super_admin, can't
  grant above your own level) and writes an audit record. Not wired to
  any route yet (no Users module exists) — see
  `Modules\Core\Http\Requests\ChangeUserRoleRequest` for the reusable
  validation half.
- `Modules\Core\Support\Nav::visibleItems($user)` — ability-filtered nav
  items for the sidebar/bottom nav.
- See `.claude/rules/authorization.md` for the full convention.
