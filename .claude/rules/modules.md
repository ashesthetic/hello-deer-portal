---
paths: modules/**/*.php
---

# Module code conventions

- Extend Core's base classes, not the framework's directly: controllers
  extend `Modules\Core\Http\Controllers\Controller`, form requests extend
  `Modules\Core\Http\Requests\FormRequest`, models extend
  `Modules\Core\Models\Model`, services extend `Modules\Core\Services\Service`.
- A module's own service provider extends
  `Modules\Core\Support\ModuleServiceProvider` and overrides only
  `moduleName()` plus whichever of `$policies` / `$navItems` it needs — it
  should not override `boot()`, `registerRoutes()`, etc. unless the module
  has a genuinely unusual requirement (Core's own provider is the only
  current exception, and it explains why in its own docblock).
- Every business-data model (anything with its own database table
  representing a real record, not a pivot/lookup) uses two traits
  together: `Modules\Core\Concerns\BelongsToStore` and
  `Modules\Core\Concerns\SoftDeletes` (a thin wrapper around Illuminate's
  own trait that adds `deleted_by` and cascade hooks — never use
  `Illuminate\Database\Eloquent\SoftDeletes` directly). `module:make-model`
  already scaffolds this — don't drop either without a specific reason,
  and note the reason in a comment if you do (or a reasoned
  `#[NotSoftDeleted(...)]` for the rare model that must opt out of soft
  deletes entirely — see `.claude/rules/soft-deletes.md`). Auditing is
  separate and automatic (no trait) — see `.claude/rules/auditing.md`;
  the one thing a new model still asks for is a
  `#[Audited(AuditTier::...)]` attribute, which `module:make-model` also
  scaffolds.
- Money columns are cast via `Modules\Core\Casts\MoneyCast` and read as
  `Modules\Core\ValueObjects\Money` — never a raw `decimal` column, never
  a float anywhere in the calculation. Fuel volume/price use
  `FuelVolumeCast`/`FuelPriceCast` the same way.
- Don't `use` another module's `Models\` namespace directly (Core is the
  one exception — every module may depend on Core). Need data from
  another module? Add an interface to that module's `Contracts/`, bind it
  in that module's own service provider, and depend on the interface —
  or listen for a domain event it dispatches. See
  `docs/adr/0001-module-boundaries.md`.
- A module's `routes/web.php` and `routes/api.php` should be a plain list
  of `Route::` calls — no `->middleware()`, `->prefix()`, or `->name()`
  wrapping. `ModuleServiceProvider::registerRoutes()` already applies
  web+auth middleware and a kebab-case prefix centrally.
- New tables live in that module's own `database/migrations/` — never add
  a column to another module's table via your own migration. A foreign
  key to another module's table (e.g. to `stores.id`) is fine; owning
  that other module's schema is not.
- `Database\Factories\` and `Database\Seeders\` classes live in
  `database/factories/` and `database/seeders/` (siblings of `src/`, not
  nested inside it) — that split is load-bearing, see
  `docs/adr/0002-module-autoloading.md`.
