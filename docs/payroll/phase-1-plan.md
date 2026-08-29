# Paystubs — Phase 1 plan (schema, contracts, decisions)

No implementation in this phase. Everything here is subject to Phase 2+
STOPs before any of it is actually built.

## Decisions register

Confirmed by you:

1. **View access**: `paystubs.view` → Admin & Super Admin only. No
   Manager access, no staff self-view for v1.
2. **Zero-hours employees**: skipped, not generated — listed on the
   preview page as an exclusion with reason, never silently dropped.
3. **Corrections**: void-and-reissue. A saved paystub is never edited
   in place; a correction soft-deletes the original with a required
   reason (`deleteWithReason()`, Financial tier) and generates a
   replacement, linked back to it.
4. **Payroll start date**: `2026-01-01`, stored as a config value
   (`config('paystubs.payroll_start_date')`), bounding how far back the
   Generate page looks for ungenerated pay dates.

Adopted as low-risk defaults, not separately blocked on — flag now if
any of these should be a real decision instead:

5. **Salaried employees**: out of scope for v1. Both legacy sources are
   hourly-only (findings doc, Open Question 6) — no salaried employee
   exists in either data model today. `hourly_wage_cents` stays the
   only pay-rate concept; adding salary support later is a schema
   addition, not a rework.
6. **Mid-period hires/terminations**: no special proration logic is
   built. `WorkHour` rows only exist for dates an employee actually
   worked, so summing `worked_minutes` over the period window already
   naturally excludes any day outside their employment — a termination
   mid-period simply means their last `WorkHour` row falls before
   `period_end`. Nothing to build.
7. **Pay date on a weekend/holiday**: never shifted. Matches Source B
   exactly — `pay_date` is stored and used verbatim everywhere, no
   shifting logic exists anywhere in either legacy source.
8. **Partial generation**: tracked implicitly, not with a separate
   status field. Since a paystub is one row per employee per pay
   period, "has this pay date been generated" is answered by comparing
   the count of paystub rows for that `(pay_date, tax_year)` against
   the count of eligible employees (active-during-period, minus
   zero-hours exclusions) — the Generate page's pending-pay-dates list
   computes and displays this as Complete/Partial/Not started, no
   schema needed to represent it directly.

## Schema plan

### `paystubs` — one row per employee per pay period

| Column | Type | Notes |
|---|---|---|
| `id` | bigint pk | |
| `store_id` | FK `stores` | `BelongsToStore`, per non-negotiable #4 |
| `user_id` | FK `users`, restrict on delete | same restrict-not-cascade choice `work_hours.user_id` already makes |
| `pay_date` | date | verbatim, never shifted (decision 7) |
| `period_start` / `period_end` | date | from the Phase 2 pure pay-period engine, not re-derived ad hoc per view the way all three legacy implementations independently did (findings doc §5) |
| `tax_year` | smallint | year of `pay_date`, confirmed legacy rule (findings §3) — also the FK target into `payroll_rate_tables.tax_year` |
| `period_number` | tinyint 1–24 | **computed deterministically from `pay_date` by the Phase 2 engine**, not a sequential per-employee counter — Source B's own counter approach is what let its `period_number`/`pay_date` sequence drift out of sync (findings §5); this fixes that class of bug rather than inheriting it |
| `hourly_wage_cents_snapshot` | int, `MoneyCast` | wage **as used** — see wage-history caveat below |
| `worked_minutes_snapshot` | int, `DurationCast` | total minutes worked, as used |
| `regular_pay_cents` | int, `MoneyCast` | |
| `vacation_pay_cents` | int, `MoneyCast` | computation basis is a Phase 3 question, not a schema one — column exists regardless |
| `gross_pay_cents` | int, `MoneyCast` | `regular_pay_cents + vacation_pay_cents` (+ anything else added before Phase 3 is done) |
| `cpp1_cents`, `cpp2_cents`, `ei_cents`, `federal_tax_cents`, `provincial_tax_cents` | int, `MoneyCast` | one column each — see "Typed columns, not lines" below |
| `ytd_gross_cents`, `ytd_cpp1_cents`, `ytd_cpp2_cents`, `ytd_ei_cents`, `ytd_federal_tax_cents`, `ytd_provincial_tax_cents` | int, `MoneyCast` | the calculator's *output* given the prior paystub's YTD as input — not derivable from this row alone, so these are real stored columns, not accessors |
| `generated_at` | timestamp | |
| `generated_by` | FK `users` | |
| `reissue_of_paystub_id` | nullable FK `paystubs.id`, no cascade | set on the replacement row when this paystub exists because an earlier one was voided |
| `employee_display_name_snapshot` | string | frozen per `.claude/rules/snapshotting.md` |
| timestamps + `softDeletes()` + `deleted_by` | | void = soft-delete with a required reason (Financial tier) |

**Not stored, deliberately**: `total_deductions_cents` and
`net_pay_cents`. Both are always fully derived from other columns on
the same row (`total_deductions = cpp1+cpp2+ei+federal+provincial`;
`net = gross - total_deductions`) — per `.claude/rules/money.md`'s own
rule ("a computed total is an accessor, not a column, when the value is
always fully derived from other columns on the same row"), these become
`Attribute::make(get: ...)` accessors on the `Paystub` model, rejected
outright in the confirm-request validation if a submission ever
included them. This also gives Phase 3's reconciliation assertion
(`net == gross - sum(deductions)`) for free — it can never drift,
because it's never independently stored.

**Uniqueness**: one paystub per employee per pay period, but a voided
row must free up the slot for reissue (brief's failure mode #9). Same
hand-rolled shadow-column technique `work_hours`/`schedules` already
use (`.claude/rules/soft-deletes.md`'s "Unique constraints" section) —
a `STORED` generated column that's `0` for every active row and `NULL`
for every soft-deleted one, unique-indexed on
`(user_id, pay_date, tax_year, active_shadow)`. Phase 4 writes an
explicit test proving a voided paystub's slot is reissuable.

**No `employee_number_snapshot`** — the portal's `Users` module has no
"employee number" concept today (confirmed during Phase 0 codebase
scoping: `EmployeeConfidential` has no such column, nor does `User`
appear to). The paystub's own auto-increment `id` is the paystub
number, same as Source B (findings §6) — an actual employee-number
scheme isn't invented here since nothing upstream defines one.

### `payroll_rate_tables` — versioned CPP/EI/tax constants, one row per tax year

Scalar constants as their own columns (`cpp1_rate_mills`,
`cpp1_max_contribution_cents`, `cpp1_basic_exemption_cents`,
`cpp2_rate_mills`, `cpp2_lower_threshold_cents`,
`cpp2_upper_threshold_cents`, `cpp2_max_contribution_cents`,
`ei_rate_mills`, `ei_max_premium_cents`, `federal_credit_rate_mills`,
`alberta_credit_rate_mills`, `alberta_bpa_cents`,
`federal_cea_cents`, …), plus `tax_year` (unique) and
`source_citation` (string — e.g. "CRA T4127 Edition 122, 2026",
answering Open Question 2 explicitly rather than leaving the source
implicit the way `lib/t4127.js` does).

Bracket tables (federal/Alberta) are a list, not a scalar — a separate
child table, `payroll_tax_brackets` (`rate_table_id` FK,
`jurisdiction` enum `federal`/`alberta`, `threshold_cents`,
`rate_mills`, `k_constant_cents`, `sort_order`), not a JSON column —
this codebase has no precedent for JSON-blob config elsewhere, and a
relational table lets a bracket be queried/audited/reconciled per-row
the same way every other typed table in this app is.

Both tables are **Reference tier** (`#[Audited(AuditTier::Reference)]`)
— `.claude/rules/auditing.md` names "tax rates" explicitly as a
Reference-tier example. Both **skip `BelongsToStore`** with a comment,
the same documented exception `.claude/rules/migrations.md` already
carves out for `tax_rates` itself ("Reference/lookup tables that aren't
per-store data… are the deliberate exception"). Still soft-deletable
(non-negotiable #4 has no exceptions) — a rate table is never edited in
place once a paystub has used it, only superseded by a new tax year's
row.

### `paystub_hour_sources` — provenance, one row per WorkHour that fed a paystub

`paystub_id` FK, `work_hour_id` (plain int, **no FK constraint** — this
is a snapshot pointer, not a live join, so a later edit/void of the
source `WorkHour` row must never be blocked by or silently corrupt a
past paystub's provenance record, the same reasoning
`.claude/rules/snapshotting.md` already gives for skipping a FK on any
snapshot column), `work_date` (snapshot), `worked_minutes_snapshot`
(snapshot). This is what lets a generated paystub be checked later
against exactly which hours it was built from, even if those hours are
subsequently corrected.

### Typed columns, not lines — and why

The brief asks for an explicit choice between typed earnings/deduction
columns and a `paystub_lines` table, justified. Typed columns, because:
the CRA-defined deduction set (CPP1, CPP2, EI, federal, provincial) is
fixed and closed, not admin-configurable — nothing in either legacy
source, or in Hello Deer's actual practice as far as this
reconnaissance found, adds an arbitrary new deduction type at runtime.
A `paystub_lines` table pays for itself when the line types are
open-ended (union dues, garnishments, ad-hoc bonuses) — findings §3
confirms none of those exist in either legacy system today. Typed
columns are also what makes the "not stored, deliberately" accessor
rule above possible at all, and match Source B's own `payroll_records`
shape, which reconciled cleanly across all 25 real rows (Phase 0
verification). If a real one-off deduction type (a garnishment order,
say) turns out to be needed later, it's a `paystub_lines` table added
alongside the typed columns, not a replacement for them.

## Snapshot requirements — confirmed shape

Per `.claude/rules/snapshotting.md` and the brief: employee display
name (✅ `employee_display_name_snapshot`), hourly wage in cents as used
(✅ `hourly_wage_cents_snapshot`), total minutes worked as used (✅
`worked_minutes_snapshot`), the rate table version used (✅ the
`tax_year` column itself — since rate tables are keyed 1:1 by tax year,
`tax_year` *is* the version pointer, no separate column needed),
provenance (✅ `paystub_hour_sources`), who/when generated (✅
`generated_at`/`generated_by`).

**SIN is never touched by any of this.** No column on `paystubs`
references SIN in any form. A rendered paystub document that needs to
show a masked SIN reads it live through a Users-module contract at
render time — never persisted.

**Known gap, flagged rather than silently accepted**: `hourly_wage_cents_snapshot`
can only ever be "the wage `EmployeeConfidential.hourly_wage_cents` held
at generation time" — the Users module has no wage-history table, so if
an employee's rate changed between the pay period and whenever the
paystub is actually generated, there's no way to recover what it was
*during* the period specifically. This mirrors a real limitation in the
data available, not something this module's design can fix — flagged
here so it isn't rediscovered as a surprise in Phase 6.

## Contracts plan

**WorkHours → `PaystubHoursReader` (new — WorkHours currently publishes
no contracts at all; its `Contracts/` directory is empty).** Bound in
`WorkHoursServiceProvider::register()`, implemented by a new
`PaystubHoursRepository`:

```php
interface PaystubHoursReader
{
    public function totalWorkedMinutesForUserBetween(
        int $userId, CarbonImmutable $periodStart, CarbonImmutable $periodEnd
    ): int;

    /** @return list<array{work_hour_id: int, work_date: string, worked_minutes: int}> */
    public function sourceRowsForUserBetween(
        int $userId, CarbonImmutable $periodStart, CarbonImmutable $periodEnd
    ): array;
}
```

Both are a plain `WorkHour::query()->where('user_id', $userId)
->whereBetween('work_date', [...])` — overnight-shift attribution needs
no special handling here at all, because `WorkHour.work_date` already
encodes the "belongs to its start date" rule upstream, at push time
(`ScheduleHoursReader`'s own docblock, confirmed Phase 0). Phase 5's
test for a 15th-10pm→16th-6am shift verifies this contract, not a new
attribution rule.

**Users → `ActiveEmployeeReader` (exists — `active()`/`findMany()`/
`isActive()`) plus likely extensions, to confirm during Phase 5:**
Paystubs needs employees active *during the pay period*, not
necessarily active *today* — whether the existing contract's methods
are date-scoped or need a new `activeBetween(CarbonImmutable $start,
CarbonImmutable $end)` method, and whether `findMany()`'s returned
records already expose `hourly_wage_cents`/display name or a new method
is needed, is implementation detail to confirm when Phase 5 actually
wires this up — not re-guessed here.

## Abilities plan

New `modules/Paystubs/config/paystubs.php`:

```php
'abilities' => [
    'paystubs.view' => Role::Admin,       // decision 1
    'paystubs.generate' => Role::Admin,
    'paystubs.void' => Role::Admin,
],
```

Root `config/abilities.php` already seeds `view-payroll` and
`manage-accounting` (both `Role::Admin`, lines 46-47) as placeholders
for an eventual payroll/accounting module — per the established
refinement pattern (Entry/Employee/Users/WorkHours all moved their own
abilities out of root config into their own module config the same
way), these two placeholder names should be retired from root config
once Paystubs defines its own, rather than left as unused dead
placeholders alongside a real, separate ability set.

## What's still open, carried forward from Phase 0

Not re-litigated here — these need rulings before Phase 3 specifically
(the calculation engine), not before schema work:

- Which system (if any) reflects Hello Deer's *real* payroll — an
  external provider's actual output would be the strongest validation
  source, if one exists (findings §0, Open Question 1).
- The confirmed-live Alberta bracket bug: port verbatim (with a loud
  comment) or fix to `0.12` (needs an external, cited source, not an
  assumption) (Open Question 3).
- The rounding conflict — Source B rounds at nearly every step; the
  brief's Phase 3 instruction says round once (Open Question 8).
- TD1/claim codes: collected at all, or is a flat BPA for everyone an
  accepted simplification (Open Question 5)?

## Next

Phase 2 (pure pay-period engine — value object, `payDateToPeriod()`/
`periodToPayDate()`, no database) is next, and is itself its own STOP
before Phase 3. Nothing here creates a migration or a model yet.
