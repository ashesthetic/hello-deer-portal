# 0001. Module Boundaries

## Status

Accepted

## Context

Hello Deer Portal will grow to six business modules (Entry, Employees,
Accounting, Reports, Tools, Users) added one at a time, by different people,
over a long period. Without an enforced boundary, a Laravel app this shape
tends toward one of two failure modes: a "god" `app/` directory where every
module's models/controllers/services pile into shared namespaces and nobody
can tell what depends on what, or tightly-coupled modules that directly
`use` each other's Eloquent models, making any one module impossible to
understand, test, or delete in isolation.

## Decision

- Every module owns its own controllers, models, services, routes,
  migrations, views, tests, config, and translations under `modules/{Name}/`.
- **Core is the only module every other module may depend on directly** —
  its base classes, value objects, contracts, and shared UI are the
  foundation everything else is built on.
- **A module may not import another (non-Core) module's Eloquent model
  directly.** Cross-module reads go through a published contract (an
  interface in that module's `Contracts/`, bound in its own service
  provider) or a domain event. This is enforced by convention and code
  review today, not by a static analysis rule — worth adding
  (`deptrac`/a custom PHPStan rule) once there are enough modules for a
  violation to be easy to miss.
- A foreign key crossing module boundaries at the **database** level is
  fine (e.g. a future Entry table referencing `stores.id`, which lives in
  Core) — the rule is about application-layer coupling (importing another
  module's Model class into your own code), not the schema.
- Adding a module never means editing a core file: no line in
  `bootstrap/providers.php`, `routes/web.php`, or `composer.json` changes
  when `modules/Entry/` is scaffolded. See 0002 for how.

## Consequences

- A module can be deleted (`rm -rf modules/Entry`) without hunting for
  references scattered through other modules' code — only Core is a
  guaranteed dependency.
- Sharing data between two business modules costs a little more up front
  (defining a contract instead of just importing a model), which is the
  intended friction — it forces the dependency to be explicit and
  reviewable.
- Core has to genuinely earn "everything may depend on this" — it stays
  foundational (base classes, money/tax/timezone/multi-store primitives,
  auth, shared UI) and never accumulates business logic that belongs to a
  specific module.
