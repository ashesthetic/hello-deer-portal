---
paths: "modules/**/database/migrations/**/*.php"
---

# Migration conventions

- Generate with `php artisan module:make-migration {Module} {name} --create=table`
  (or name it `create_{table}_table` and omit `--create`) — this puts the
  file in the right module's `database/migrations/`, with a real
  timestamp, so cross-module ordering stays deterministic without any
  manual timestamp bookkeeping.
- A migration lives in the module that **owns** the table. A foreign key
  to another module's table (most commonly `stores.id` in Core) is fine;
  adding a column to another module's table from your own migration is
  not — that's that other module's migration to write.
- Every business-data table gets `$table->foreignId('store_id')->constrained();`
  — multi-store readiness from day one, even though there's one store
  today. Reference/lookup tables that aren't per-store data (the way
  `tax_rates` isn't) are the deliberate exception — comment why if you
  add one.
- Money is `$table->integer('..._cents')` (or `unsignedInteger` if it can
  never be negative) — never `decimal`/`float` for currency. Fuel volume
  and price are integer columns scaled ×1000 (3 decimal places) the same
  way — see `docs/adr/0003-money-and-audit-trail.md`.
- Every table a model with `SoftDeletes` maps to needs
  `$table->softDeletes();` and the standard `$table->timestamps();` — no
  hard-deleting a financial record, ever. Auditing itself needs no
  migration-side setup — every table's model is audited automatically,
  see `.claude/rules/auditing.md`.
- Don't hand-edit a migration that's already run in any shared
  environment (staging/production) — write a new migration instead, the
  same as you would on any Laravel app.
- A shift/financial table (one whose records are keyed to a business
  day, not a calendar day — see `Modules\Core\ValueObjects\BusinessDay`'s
  own docblock) adds `$table->date('business_date')->index();` and
  pairs it with `Modules\Core\Concerns\HasBusinessDate` +
  `Modules\Core\Casts\BusinessDateCast` on its model. Not every table
  needs this column — `module:make-migration`'s stub only comments an
  example line rather than adding it unconditionally, since the
  generator has no way to know if a given table is business-day-scoped.
  See `.claude/rules/datetime.md`.
