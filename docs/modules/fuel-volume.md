# Fuel Volume (`modules/FuelVolume`)

A store's daily fuel-tank reading — one record per
`(store_id, business_date)`, entered independently of Daily Data's own
fuel *sales* panel even though both ultimately read the same physical
tanks. The first module staff can write to, not just read — see
"Authorization" below for what that changes. `#[Audited(AuditTier::Financial)]`
and soft-deletable throughout.

## Why there is no foreign key to `daily_entries`

Fuel Volume and Daily Data are keyed by the same `(store_id, business_date)`
pair but are entered independently, by different roles, at different
times of day — a fuel volume reading routinely happens before Daily Data
exists for that day at all. A foreign key would mean fuel volume
couldn't be entered until Daily Data was, which isn't how a real shift
works. The two modules read the same tanks from opposite directions
(Daily Data: what the POS says was sold; Fuel Volume: what the tank
gauge says is left) and are reconciled by a human, not a constraint.
This module also has no code-level reference to `Modules\Entry`
anywhere (own `FuelGrade` enum, own `FuelVolumeEntryStatus`, no `use
Modules\Entry\...` import) — see `docs/adr/0001-module-boundaries.md`.
The one place this module publishes something for another module to
consume is `Contracts\FuelVolumeReader`, the same published-contract
pattern `Modules\Entry\Contracts\DepartmentRepositoryContract` already
established for its own external-table read.

## Field map

`fuel_volume_entries` is the parent record.

| Column | Notes |
|---|---|
| `business_date` | The business day this entry is *for* — a plain calendar-day label, not derived from an instant. See `Modules\Core\Concerns\HasBusinessDate`. |
| `status` | `draft` \| `complete` (`FuelVolumeEntryStatus`). Draft skips completeness validation on save — types and the `(store_id, business_date)` uniqueness constraint still apply either way. A `complete` entry can only be reopened by manager and above — see "Authorization". |
| `notes` | Free text. |
| `created_by`, `updated_by`, `deleted_by`, timestamps | |

Unique on `(store_id, business_date)`, ignoring soft-deleted rows — the
same hand-rolled composite shadow-column technique `daily_entries` uses
(`.claude/rules/soft-deletes.md`'s "Unique constraints" section), not
the single-column `uniqueActive()` macro.

**`fuel_volume_entry_grades`** — one row per grade (`regular`, `premium`,
`diesel` — `Modules\FuelVolume\Enums\FuelGrade`, its own enum, not a
reuse of `Modules\Entry\Enums\FuelGrade`, which has a fourth `Midgrade`
case for Daily Data's unrelated fuel-sales tracking). All three rows
always exist alongside the parent, zeroed if unused — the same "one row
per fixed enum case, always all present" shape `daily_entry_card_transactions`/
`daily_entry_fuel_sales` already established. Unique on
`(fuel_volume_entry_id, grade)` (no shadow-column trick needed — these
rows only ever soft-delete via the parent's cascade, never
independently).

| Column | Scale | Value object / cast | Notes |
|---|---|---|---|
| `tc_volume_ml` | ×1000 (exact millilitres) | `FuelVolume` / `FuelVolumeCast` | The tank's total-corrected volume reading, litres to 3 decimals — pump-meter precision, reused as-is from Core (built for Daily Data's own fuel sales, but general-purpose). |
| `product_height_mm_tenths` | ×100 (numerically hundredths of a centimetre — see below) | `ProductHeight` / `ProductHeightCast` | The dip-stick product height reading. The gauge reads centimetres to 2 decimals; the column name describes the same integer in tenths-of-a-millimetre terms instead — both are exactly the same number, just named from whichever unit is clearer to the reader. |
| `price_per_litre_mills` | ×1000 (exact mills-per-litre) | `FuelPrice` / `FuelPriceCast` | Dollars per litre, typed in from the pump display — Canadian pump pricing's tenth-of-a-cent convention (`$1.459`/L), reused as-is from Core. See `.claude/rules/money.md`'s own amendment on why this is mills, not cents. |
| `added_volume_ml` | ×1000, same as `tc_volume_ml` | `FuelVolume` / `FuelVolumeCast` | **Not form-writable** — a materialized rollup, summed from this grade's own `fuel_volume_entry_deliveries` rows and rewritten inside the same transaction as the parent save (`FuelVolumeEntryService::rewriteAddedVolumeRollup()`), the same "recalculate and rewrite, not diff-and-patch" pattern `daily_entry_section_totals` already uses. Deliberately excluded from `$fillable` so a crafted request can't write to it directly — see that model's own docblock. |

**`fuel_volume_entry_deliveries`** — one row per delivery ticket, a
*sibling* cascade child of the parent (not nested through
`fuel_volume_entry_grades`), so the whole tree soft-deletes/restores
under one correlation ID at a single cascade level. A repeater, not a
fixed set of rows — a day with no delivery has zero rows, not an error.
No DB-level unique on `ticket_number`: a hard constraint would need
store-wide, cross-entry scope to mean anything (the same number can
legitimately recur across different stores or dates), which is a bigger
call than this table needs to make.

| Column | Notes |
|---|---|
| `grade` | Same `FuelGrade` enum as the grade rows. |
| `ticket_number` | The delivery ticket / bill-of-lading number. |
| `volume_ml` | This delivery's volume — `FuelVolume` / `FuelVolumeCast`, same ×1000 scale as `tc_volume_ml`. |

## Why "dispensed" is never stored

`FuelVolumeCalculator` computes, per grade, on every read: previous TC
volume + added volume − current TC volume. This is display-only,
computed fresh every time (`FuelVolumeCalculator::forGrade()`), never
written to a column, for the same reason `daily_entries.variance_cents`
is the *one* exception that does get stored rather than the rule: a
dispensed figure only means anything relative to whichever prior
Complete entry currently happens to be the most recent one for that
grade — soft-delete or restore an entry anywhere in the sequence and
every later figure would need recomputing anyway, so storing it would
mean either a cascade of rewrites on every unrelated save, or a value
quietly going stale. Computing it on read costs one extra query per
grade and is always correct. It never blocks a save either way — a
negative dispensed figure (TC volume rose more than added fuel
accounts for) or a multi-day gap since the last entry both surface as a
warning string on the same result, not a validation error.

## Authorization

`config/fuel-volume.php`'s own `abilities` key (not the root
`config/abilities.php` — see that file's own docblock on the module-
contribution pattern):

- `view-fuel-volume` / `manage-fuel-volume` — **staff and above**. The
  first module in this app where staff can write, not just read.
- `delete-fuel-volume` — admin and above.

The flat ability floor above is only half the picture —
`FuelVolumeEntryPolicy` is the first genuine record-level Policy class
in this codebase (Daily Data's own equivalent docblock explains why it
has none: it dropped a lock-after-days rule entirely in its own Phase
0). Three checks on `update()`, in order:

1. The `manage-fuel-volume` floor itself.
2. **Lock window** — an entry older than `config('fuel-volume.lock_after_days')`
   (default 2) is editable only by admin and above, regardless of who
   created it.
3. **Reopening** — a `complete` entry can only be edited (including
   reopening it back to `draft`) by manager and above; staff can freely
   edit their own still-`draft` entry.

A locked-out staff member still *sees* the edit page — read-only,
inside a disabled `<fieldset>`, with a banner explaining why and who to
ask — rather than a 403; only the actual submit enforces the real
policy. See `FuelVolumeEntryController::edit()`'s own docblock.

## Extensibility

Every place this module cares about "which grades exist" — the create/
edit form's three panels, the index table's columns and month-totals
strip, `FuelVolumeCalculator` — iterates `FuelGrade::cases()` or takes a
`FuelGrade` argument; none of them hardcode `regular`/`premium`/`diesel`
as a literal list. `FuelVolumeEntry::gradeRow(FuelGrade $grade)` is the
one shared lookup point this all funnels through, and is deliberately a
plain `where('grade', $grade->value)` query rather than a `match` over
the model's own `regular()`/`premium()`/`diesel()` named accessors — an
earlier version did exactly that and threw `UnhandledMatchError` the
moment a fourth grade was added during this module's own build-time
extensibility check, before being fixed to the query-based version
documented here. Those three named accessors themselves are still fine
to keep fixed — a real fourth grade would legitimately want a real
fourth named accessor too, the same way it would want a fourth `label()`
match arm; the difference is that neither of those requires touching
the form, the index, or the calculator.
