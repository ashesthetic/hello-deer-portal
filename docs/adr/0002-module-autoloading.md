# 0002. Module Class Autoloading

## Status

Accepted

## Context

Every module needs its `Modules\{Name}\...` classes under `modules/{Name}/src`
to autoload, and its `Modules\{Name}\Database\Factories\...` /
`...\Database\Seeders\...` classes under `modules/{Name}/database/{factories,seeders}`
to autoload too — without requiring a `composer.json` edit (and a
`composer dump-autoload`) every time `module:make` scaffolds a new one,
which would violate the "adding a module never touches a core file" rule
(ADR 0001).

Two real options were on the table:

**Option A — Composer PSR-4, one generic rule.** A single entry like
`"Modules\\": "modules/"` in `composer.json` autoloads any module without
further edits, *if* class paths mirror `modules/{Name}/{Rest}.php` exactly
— no `src/` subdirectory. That conflicts with the directory layout this
project wants (`src/`, `database/`, `resources/`, `routes/`, `config/`,
`tests/` all as siblings under a module). Getting `src/` back would mean a
*second*, per-module PSR-4 entry (`"Modules\\Entry\\": "modules/Entry/src/"`)
— which does require a `composer.json` edit and a `dump-autoload` per
module.

**Option B — a custom autoloader, wired into `composer.json` once.**
`modules/Core/bootstrap-autoload.php` registers a single
`spl_autoload_register` callback that resolves `Modules\{Name}\{Rest}` to
`modules/{Name}/src/{Rest}.php` (and special-cases `Database\Factories\` /
`Database\Seeders\` to their sibling `database/` directories) via string
manipulation — no filesystem scanning, same performance characteristics as
PSR-4. This file is registered exactly once, in `composer.json`'s
`autoload.files`, during initial setup.

## Decision

Option B. `composer.json` gets exactly one deliberate, permanent line
(`"files": ["modules/Core/bootstrap-autoload.php"]`) as the sole exception
to "no core file edits to add a module" — because it's wired once, during
this session, and never touched again as modules are added.

## Consequences

- `composer dump-autoload -o` (classmap optimization) won't inline this
  loader — it's a runtime `spl_autoload_register` callback, not a static
  PSR-4 map, so Composer can't precompute it into a classmap. In practice
  this costs one extra function call per module class resolution
  (string manipulation + `is_file()` check), which is negligible; it's
  not worth trading away "zero-touch module addition" to save it.
- Module discovery needs no Composer step at all when a module is added —
  only `php artisan module:cache` in production, mirroring how
  `config:cache` / `route:cache` work.
- The `src/` vs `database/{factories,seeders}/` split this autoloader
  encodes mirrors the root app's own `App\` (`app/`) vs
  `Database\Factories\` (`database/factories/`) convention, so it isn't a
  new idea to learn — just applied per-module.
