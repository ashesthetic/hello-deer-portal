---
paths: "modules/**/*.php, **/*.blade.php"
---

# Navigation conventions

Navigation is registered by each module, never hardcoded in a shared
file — adding a module must never mean editing Core's layout or any
other central nav list (see `docs/adr/0001-module-boundaries.md`).
`Modules\Core\Support\MenuRegistry` is the single registry every
module's service provider feeds via its own `$navItems` property; Core's
layout only ever reads the resolved tree, never a module by name.

## Registering an item

A module's `ModuleServiceProvider::$navItems` array feeds
`MenuRegistry::register()` automatically (via `registerNav()`, already
called from `boot()` — nothing to wire):

```php
protected array $navItems = [
    ['key' => 'entry', 'label' => 'Entry', 'route' => null, 'icon' => 'clipboard-document-list'],
    ['key' => 'entry.daily-data', 'label' => 'Daily Data', 'route' => 'entry.daily-data', 'parent' => 'entry', 'icon' => 'calendar-days', 'ability' => 'view-daily-entry'],
];
```

- `key` — unique across the whole app, dotted for a child (`entry.daily-data`).
  Two items sharing a key throws.
- `route` — a route **name**, not a URL, so it resolves correctly under
  the module's prefix; omit/`null` for a pure grouping parent with no
  page of its own (Entry above — an Alpine disclosure on desktop, a link
  to the generic children sub-page on mobile).
- `parent` — another item's `key`. **The parent must be registered
  before its children** — list it earlier in the same `$navItems` array.
  Registering a child before its parent, or under a key that isn't
  registered yet, throws immediately.
- `ability` — a `Gate` ability name (`config('abilities')` or the
  module's own `config('{slug}.abilities')`). An item without one is
  always visible (still subject to the "all children hidden" rule
  below). **Must resolve to a plain `Role` requirement** — an
  array-callable (record-level) ability throws the first time the tree
  is built, because nav items are evaluated per-`Role` with no live
  user/record to check against (see "Caching", below). If a nav item
  needs record-level gating, that check belongs on the destination page
  itself, not the menu.
- `order` — sequences items within their level; defaults to this
  array's position (`(index + 1) * 10`) when omitted, so most modules
  never set it explicitly. Leave gaps for later insertions.

## Two levels, maximum

A root item may have children; a child may not. Registering a
third-level item throws a `LogicException` naming both the offending key
and its already-second-level parent.

## Visibility

- **Ability-filtered, never role-filtered** — an item failing
  `can($ability)` (evaluated against the viewer's `Role`) is not
  rendered at all. No dead links, no disabled-but-visible items.
- **A parent whose own ability fails is hidden regardless of its
  children.** A parent with at least one *registered* child but zero
  *visible* children is also hidden entirely — a genuine leaf (no
  children ever registered, e.g. Dashboard) is unaffected by this rule.

## Caching

The resolved tree is cached **per `Role`** (4 fixed keys,
`menu:tree:{role}`), never per user — an ability used on a nav item is
always a `Role`-floor check, so the result is identical for every user
sharing that role. This is also *why* array-callable abilities are
banned on nav items: there's no live user/record at cache-build time to
evaluate one against.

Invalidated on deploy via the existing module-cache commands, not a
separate mechanism: `php artisan module:clear` clears all 4 role
entries, `php artisan module:cache` rewarms them immediately after — the
same "run `module:cache` before deploying" step already documented in
`CLAUDE.md`.

`MenuRegistry::reset()` clears the in-memory registration + resolve memo
only (not the persistent cache) — called once, as the first line of
`CoreServiceProvider::boot()`, the same lifecycle `Nav::reset()` used to
have.

## Active state and breadcrumbs

Computed at **render time**, never baked into the cached tree (the cache
is shared across every user with that role):

- `MenuRegistry::isActive($item)` — exact route match.
- `MenuRegistry::isAncestorActive($item)` — true if any descendant is
  active, so a parent stays expanded/highlighted while a child route is
  open.
- `MenuRegistry::breadcrumbs($routeName, $role)` — root → … → current,
  derived from the tree. `<x-breadcrumbs />` renders it automatically
  (nothing on a top-level page or an unmatched route) — never build a
  breadcrumb trail by hand in a view.

## Chrome

- **Mobile (primary):** bottom nav, top-level items only, max 5 direct
  tabs — a 6th+ root item overflows into a "More" sheet (`<x-modal>`).
  A root item with children links to the generic Core-hosted
  `menu.show` sub-page (`/menu/{key}`) listing its children as cards —
  not a hover dropdown, which doesn't exist on touch.
- **Desktop:** collapsible left sidebar; a root item with children is an
  Alpine disclosure (pre-expanded when a child route is active), never a
  second page load just to see the section's children.
- Both render from the exact same `MenuRegistry::forUser()` tree.
- Icons: `blade-ui-kit/blade-heroicons`, referenced by bare name (e.g.
  `'calendar-days'`) — resolved in views as
  `<x-dynamic-component :component="'heroicon-o-' . $item['icon']" />`
  (outline) or `heroicon-s-` (solid, used for the active state).
