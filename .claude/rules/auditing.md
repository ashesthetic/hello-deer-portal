---
paths: "modules/**/*.php"
---

# Auditing conventions

Every Eloquent model is audited automatically by a global `eloquent.*`
listener (`Modules\Core\Listeners\AuditEloquentEvents`, registered in
`CoreServiceProvider`) — there is no trait to remember, and no model can
end up silently unaudited. Two failure modes this is designed against:
**missed coverage** (a model added later that nobody audits — silent,
and you find out during a dispute) and **unusable noise** (an audit
table so full of meaningless rows nobody reads it). Tiers, below, are
what keep both in check at once.

## Tiers

Every model belongs to one of three tiers, declared with an attribute on
the class:

```php
use Modules\Core\Attributes\Audited;
use Modules\Core\Enums\AuditTier;

#[Audited(AuditTier::Financial)]
final class Invoice extends Model { /* ... */ }
```

| Tier | Behaviour |
|---|---|
| `AuditTier::Financial` | Written inside the same DB transaction as the change. Never purged. Eligible for settlement snapshots (`Audit::snapshot()`). Money, payroll, invoices, daily entries, fuel prices. |
| `AuditTier::Operational` | Retained, synchronous. **The default for an unclassified model.** Schedules, employees, vendors, users, role changes. |
| `AuditTier::Reference` | Event + actor only — no field diffs — and purged after 12 months (`audit:purge-reference`, scheduled daily). Lookup/config tables: fuel grades, tax rates, categories, settings. |

An unclassified model is still audited (`AuditTier::Operational`) — never
silently unaudited — but `php artisan audit:coverage` lists it
`UNCLASSIFIED`, and `audit:coverage --check` (wired into `composer
check`) fails the build until someone is explicit. That's the whole
mechanism for closing the "missed coverage" gap: coverage never depends
on remembering to add anything: it depends on the build refusing to pass
until every model has said what it is.

`#[NotAudited('reason')]` opts a model out entirely — the reason is
required (an empty one throws), so an exclusion is always reviewable,
never silent:

```php
// Right — explicit tier:
#[Audited(AuditTier::Financial)]
final class Invoice extends Model { /* ... */ }

// Right — a deliberate, reasoned exclusion:
#[NotAudited('Derived cache table, rebuilt nightly from Invoice — auditing it would be noise.')]
final class InvoiceSummaryCache extends Model { /* ... */ }

// Wrong — not actually wrong (still audited as Operational), but
// `audit:coverage --check` fails the build until this is classified:
final class NewThing extends Model { /* ... */ }
```

## What you never have to do

- Add a trait. `BelongsToStore` and `SoftDeletes` are still the pair
  every business-data model uses together (see CLAUDE.md non-negotiable
  #4) — auditing itself isn't a trait any more.
- Register anything per-model. The global listener already sees every
  `eloquent.*` event, present and future.
- Write redaction rules for an obviously sensitive column. Anything
  matching `config('audit.redact_patterns')` (`*password*`, `*token*`,
  `*secret*`, `*_sin`, `*api_key*`, …) is logged as changed with its
  value masked, automatically. A model can extend the pattern list with
  `public static array $auditRedact`, but none must.
- Convert a foreign key, money column, date, or enum to something
  readable for the history view. `AuditValueResolver` does that at
  render time from cast introspection and relation naming conventions.

## Bulk operations bypass the listener — this is unfixable, so it's banned

`->update()`/`->delete()` on a query builder, `->saveQuietly()`, and
`->withoutEvents()` all skip Eloquent's model events entirely — the
audit listener never sees them. `scripts/check-conventions.sh` bans all
three (`composer check` runs it). The escape hatch requires a reason,
unlike the older role-comparison checks in the same script:
`// check-conventions-ignore: <reason>`. `audit:purge-reference`'s bulk
delete of expired Reference-tier rows is the one sanctioned example —
copy that pattern for the rare other genuine case (a documented data
migration, or a seeder already wrapped in `Audit::disableFor()`).

```php
// Wrong — bypasses Eloquent events, so the audit listener never runs:
Setting::query()->where('key', $key)->delete();

// Right — a model-instance delete fires the events the listener needs:
Setting::query()->where('key', $key)->first()?->delete();
```

Seeders that shouldn't leave a trail at all use the scoped
`Audit::disableFor(fn () => ...)` helper — there is deliberately no
global environment off-switch; the day auditing is left disabled in
production is the day the trail has a gap.

## Many-to-many pivot changes are the same kind of gap

`attach()`/`detach()`/`sync()` on a `BelongsToMany` perform a raw
pivot-table query — confirmed, this Laravel version fires no
`PivotAttached`/`PivotDetached`/`PivotSynced` events, so the listener can
never see one on its own. Same treatment as bulk ops: banned by
`scripts/check-conventions.sh`, with
`Modules\Core\Concerns\AuditsPivotChanges`'s `auditedAttach()`/
`auditedDetach()`/`auditedSync()` as the sanctioned way to get a pivot
change into a parent model's history (`$this->auditedAttach($this->tags(), $tagIds)`
instead of `$this->tags()->attach($tagIds)`).

## History on a record's detail page

```blade
<x-audit-history :subject="$invoice" />
```

Gated on `can('view-audit-history')` (Manager+) — renders nothing at all
for a viewer who can't see it, per the "hide actions, don't disable"
convention in `.claude/rules/blade-ui.md`. Grouped by `correlation_id`
(one UUID per request/console invocation/queued job, stamped before any
model changes so one form submission touching many rows renders as one
timeline event, not many), reverse-chronological, lazy-loaded via Alpine.

A global browser lives at `/audit-log` (hosted in Core, not a "Tools"
module — see the note on Core-hosted routes in
`Modules\Core\Providers\CoreServiceProvider::registerAuditRoutes()`),
gated on `view-audit-log` (Admin+).

## Settlement snapshots

For a record that gets locked or settled, `Audit::snapshot($record)`
writes one full, immutable attribute snapshot alongside the ordinary
diff rows the lock-write already produces — diff replay is only as
trustworthy as the weakest bypass in the chain, and a snapshot is the
belt to that trail's suspenders. Implement
`Modules\Core\Contracts\Settleable` to give it a label, or pass one
explicitly. No model uses this yet (Entry/Accounting don't exist) — the
mechanism is built ahead of need.

## What's still true

`Money`/`FuelPrice`/`FuelVolume` cast columns are recorded as their true
raw (pre-cast) scalar in `changes`, exactly as before — never a
formatted display string. Dates/times in `changes` are the raw stored
UTC value; `<x-audit-history>` resolves them through `AppDate` at render
time, never an ad-hoc `->format()`. `store_id` scoping, soft deletes,
and every other existing non-negotiable are unaffected by any of this.
