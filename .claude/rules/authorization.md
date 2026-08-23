---
paths: "modules/**/*.php"
---

# Authorization conventions

Four fixed, numerically-leveled roles — no permissions table, no Spatie:

| Role | Level | Who |
|---|---|---|
| `super_admin` | 40 | Full access incl. user mgmt + destructive ops |
| `admin` | 30 | Owner-level, everything except super-admin-only ops |
| `manager` | 20 | Shifts, entry, schedules, most reports |
| `staff` | 10 | Cashiers — daily entry + own schedule only |

`Modules\Core\Enums\Role` is the source of truth for the hierarchy
(`level()`, `atLeast()`, `assignableBy()`). `config/abilities.php` maps a
kebab-case ability name to a minimum `Role` (or an array-callable for a
check more complex than a role floor). Every authorization check
app-wide goes through `can()`/`Gate` against an ability — **never** a
direct role comparison, anywhere outside `Role.php`, `User.php`'s own
helper methods, `UserRoleService`, and `config/abilities.php` itself.
`composer check` runs `scripts/check-conventions.sh` to catch this
mechanically.

```php
// Wrong — bypasses the ability map, breaks the moment the role
// hierarchy or ability requirements change, and is exactly what
// scripts/check-conventions.sh bans:
if ($user->role === Role::Manager || $user->role === Role::Admin) {
    // ...
}

// Right — the ability, not the role, is the thing every call site
// checks; the map is the one place that ever names a role directly:
if ($user->can('manage-schedules')) {
    // ...
}
```

## Contributing an ability from a module

A module adds an `'abilities'` key to its own `config/{module}.php`
(merged the normal way via `ModuleServiceProvider::registerConfig()`):

```php
// modules/Demo/config/demo.php
use Modules\Core\Enums\Role;

return [
    'abilities' => [
        'demo.delete-item' => Role::Manager,
    ],
];
```

`CoreServiceProvider` gathers `config('abilities')` plus every enabled
module's `config("{module-slug}.abilities", [])` and registers each as
a real `Gate::define()`, deferred to `$this->app->booted()` so every
module's config is guaranteed already merged. No per-module hook to
wire — adding the key is enough.

A value is either a `Role` (checked via `$user->hasAtLeast($role)`), or
an array-callable `[SomeClass::class, 'method']` for record-level logic
(e.g. "staff can view *their own* schedule, not anyone else's") —
deliberately never a raw `Closure`: `config:cache` runs `var_export()`
on the whole merged config array, and closures aren't cache-safe.
Backed-enum cases (`Role::Staff` etc.) are var_export-safe, so `Role`
values are fine to cache.

## Route protection

- Gate a whole module's routes: set `protected ?Role $minimumRole =
  Role::Manager;` on the module's own `ServiceProvider` subclass — one
  line, no change to its `routes/web.php`.
- Gate a single route by a specific ability: the standard
  `->middleware('can:some-ability')` already works — Laravel's built-in
  `can` middleware resolves any Gate-registered ability.

## UI

- Nav items are ability-gated, not role-gated — see
  `Modules\Core\Support\MenuRegistry` and `.claude/rules/navigation.md`.
  A nav item's `ability`, if given, must resolve to a plain `Role`
  requirement — the tree is cached per role, so a record-level
  (array-callable) ability can't be used on one.
- Hide actions the user can't perform with `@can`/`@cannot` — don't
  render a disabled button. See `.claude/rules/blade-ui.md`.
- `<x-role-badge :role="$user->role" />` renders a role label/pill.

## Safety rails (server-side, enforced in `Modules\Core\Services\UserRoleService`)

- Nobody can change their own role.
- The last `super_admin` can't be demoted or deleted (also enforced at
  the model layer — `User`'s own `deleting` guard blocks a hard delete
  from any call site, not just through the service).
- An actor can never grant a role above their own level
  (`Role::assignableBy()`).
- Every role change is written to the audit trail — `User` carries
  `#[Audited(AuditTier::Operational)]`, so the global `eloquent.*`
  listener captures `$target->save()`'s role change automatically as an
  ordinary `updated` event; `UserRoleService` no longer writes to the
  audit trail directly. Password rehashes are logged too, but masked by
  the redaction config rather than skipped — see
  `.claude/rules/auditing.md`.
