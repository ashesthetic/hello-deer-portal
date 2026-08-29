# Payroll conventions

`Modules\Paystubs` computes and issues semi-monthly paystubs — CPP/CPP2/
EI/federal/Alberta tax withheld from an hourly employee's worked hours.
This is the highest-stakes financial code in the app: a mistake here is
either an underpaid employee or a CRA remittance problem. Everything
below is a direct consequence of that, not abstract caution — each rule
traces to a specific decision made (and, in two cases, a specific bug
caught) while building this module. See `docs/payroll/legacy-findings.md`
for the two legacy systems this module's tax math was extracted from,
and `docs/payroll/phase-1-plan.md` for the schema/decisions register
this module was built against — both stay in the repo permanently as
the audit trail for *why* the math is what it is, not just what it is.

## Integer cents throughout — no floats, anywhere, including intermediates

`Modules\Paystubs\Services\PayrollCalculator` is a from-scratch integer
port of the legacy `lib/t4127.js` tax engine, not a translation that
happens to use `Money` at the boundaries — every intermediate value
inside `calculate()` is an integer number of cents, and every rate is
an integer scaled by `PayrollRateTable::RATE_SCALE` (parts-per-million).
Where the legacy engine divides (annualizing, de-annualizing by the pay
frequency, a tax-credit slope), this port does the same division as
exact integer numerator/denominator arithmetic, rounded once via
`Modules\Paystubs\Support\Rounding::halfUp()` — never a float division
anywhere in the call chain. `Rounding::halfUp()` implements exact
round-half-up (ties toward positive infinity, matching JavaScript's
`Math.round()`, which the legacy source's own `round2()` approximates
with a `+ Number.EPSILON` fudge this port doesn't need, since exact
integer arithmetic has no floating-point representation error to
correct for).

**Round where the legacy source actually rounds, not "once" on
principle.** The general engineering instinct — round once, at the end
— does not hold here: Source B rounds to the cent after nearly every
intermediate step (CPP1, EI, the CPP enhancement factor, the annualized
income figure, each tax credit, federal tax, provincial tax, CPP2 all
individually rounded). `PayrollCalculator` reproduces that exactly,
with every `Rounding::halfUp()` call commented against the specific
line in `lib/t4127.js` it reproduces — because the acceptance
requirement (real historical paystubs reproduce to the cent) can only
be satisfied by matching the source's actual behaviour, not a cleaner
hypothetical one. 21 of 25 real fixture rows reproduce exactly under
this rule; the fixtures that don't are a documented, evidenced data
issue in the source data itself, not a rounding mismatch — see the
Discrepancy Log at the end of `docs/payroll/legacy-findings.md`.

A gross-pay derivation that isn't part of the ported engine (regular
pay from worked minutes × hourly wage,
`Modules\Paystubs\Services\PaystubGenerationService::preview()`) uses
the same `Rounding::halfUp()` helper, matching the legacy source's own
`Math.round(hours * rate * 100) / 100` for that specific computation —
one shared rounding primitive, not a second rounding rule invented for
a new calculation.

## Versioned rate tables, one per tax year — the calculator never knows what year it is

`Modules\Paystubs\Models\PayrollRateTable` (+ child
`PayrollTaxBracket` rows) is a real, persisted, `Role::Admin`-managed
table — CPP1/CPP2/EI/federal/Alberta constants for exactly one tax
year, unique-active per `tax_year`
(`payroll_rate_tables`/`payroll_tax_brackets` migrations). Rate columns
are `Modules\Core\ValueObjects\Percentage` (basis points) via
`PercentageCast` — the same established scaled-integer pattern
`TaxRate::rate_basis_points` already uses, not a bespoke scale.

**`PayrollCalculator` never queries this table, never reads
`config()`, never asks what year it is.** It only ever receives an
already-resolved `Modules\Paystubs\ValueObjects\PayrollRateTable` (a
pure, Eloquent-free value object) as an explicit constructor argument
to `PaystubCalculationInput`. `PayrollRateTable::toCalculationRateTable()`
is the one bridge from the persisted model to that pure shape — every
real calculation crosses it exactly once, at the point
`Modules\Paystubs\Services\PaystubGenerationService::preview()` looks
up the rate table for the pay date's own tax year. This is what
guarantees a historical paystub's own figures never change when next
year's rate table is added — the new row doesn't exist yet at the
moment a past paystub was calculated, and even after it does, nothing
about generating a *new* paystub for last year re-reads this year's
table (the lookup is always `where('tax_year', $period->taxYear)`, not
"the latest one").

The confirmed-live Alberta bracket bug found in Source B (a `rate: 122`
literal instead of the presumed `0.12`, for annualized income
$154,259–$185,111 — see `docs/payroll/legacy-findings.md` §3) is
ported into `PayrollRateTable::fromSourceB2026Constants()` **verbatim**,
not silently corrected — this app does not invent tax law from an
inline `// Sources indicate` comment. What it does add is a guard,
`Modules\Paystubs\Exceptions\ImplausibleTaxRateException`, thrown by
`PayrollCalculator::applyBrackets()` the moment a real calculation
would actually select a bracket at or above 100% — so the bad value can
sit in a rate table's data without ever producing a real six-figure
"tax" on a real paystub. A corrected rate, if one is ever supplied,
needs an actual cited CRA source, not an assumption — see Open
Question 3 in the findings doc.

## YTD is always a caller-supplied input — the calculator never looks it up

`PaystubCalculationInput`'s six `ytd*PrevCents` fields are the running
totals from the employee's own most recently *saved* paystub in the
same tax year (zero for their first period of the year) —
`PaystubGenerationService::priorYtdFor()` is the one place that lookup
happens, ordering by `period_number` (not `pay_date` — see below) and
handing the result to the calculator as plain arguments.
`PayrollCalculator::calculate()` has no database access at all; it
applies the CPP1/EI annual-maximum caps and the CPP2 prorated-target
mechanism purely against whatever YTD figures it was given. This is
deliberate, not incidental — an employee who has hit the EI maximum
mid-year must stop contributing, and the only way to guarantee that
without also risking a calculator that silently trusts a stale or
wrong lookup is to make the caller responsible for supplying the
correct YTD explicitly, every time.

## Every generated paystub snapshots what it was calculated from

Per `.claude/rules/derived-records.md`, `Modules\Paystubs\Models\Paystub`
freezes at generation time: `employee_display_name_snapshot`,
`hourly_wage_cents_snapshot`, `worked_minutes_snapshot`, and the rate
table version used (`tax_year` itself — rate tables are keyed 1:1 by
tax year, so there's no separate version column to keep in sync).
Provenance — exactly which `work_hours` rows fed the worked-minutes
figure — is its own child table,
`Modules\Paystubs\Models\PaystubHourSource`, with **no foreign key**
back to `work_hours`: it's a snapshot pointer (`work_hour_id` as a
plain int, plus its own frozen `work_date_snapshot`/
`worked_minutes_snapshot`), so a later edit or void of the source hours
row can never retroactively corrupt or block a past paystub's own
record of what it was built from.

**A known, accepted limitation, not something this design can fix:**
`Modules\Users\Models\EmployeeConfidential` has no wage-history table,
only a current value — `hourly_wage_cents_snapshot` can only ever
freeze whatever `Modules\Users\Contracts\EmployeeWageReader` returns
*at generation time*, not whatever the wage genuinely was during the
pay period if it changed in between. Flagged in
`docs/payroll/phase-1-plan.md`; not solved here.

## SIN is never persisted onto a paystub, in any form

No column on `paystubs` references SIN, masked or otherwise. The
printed paystub document (`modules/Paystubs/resources/views/show.blade.php`)
reads a masked SIN live, at render time, through
`Modules\Users\Contracts\MaskedSinReader::maskedSinFor()` — which
itself only ever returns `EmployeeConfidential::maskedSinNumber()`'s
already-masked output ("•••-•••-123"), never the real value. If a
future paystub-adjacent feature is ever tempted to store SIN "for
convenience" (a bulk export, a T4-generation feature), don't — read it
live through this same contract, the same way the paystub document
itself does.

## Tax year is the year of the *pay date*, not the period

A pay date of 7 Jan 2027 covering 16–31 Dec 2026's work is a **2027**
paystub — confirmed as the legacy system's actual behaviour, not just
the intended one (`routes/payroll.js:119`:
`payYear = new Date(pay_date).getFullYear()`).
`Modules\Paystubs\ValueObjects\PayPeriod::payDateToPeriod()` sets
`taxYear` from the pay date's own year for exactly this reason, and
`Modules\Paystubs\Models\Paystub.tax_year` is what both the rate-table
lookup and the YTD-chain lookup key off — never the period's year.

## The semi-monthly period mapping — and why it doesn't drift

- Pay date the 22nd of month M → period is the 1st–15th of month M.
- Pay date the 7th of month M → period is the 16th–end of month M−1.

`PayPeriod::payDateToPeriod()`/`periodToPayDate()` are the only place
this conversion happens — pure `CarbonImmutable` arithmetic, no
database, no config, no "now" (dates as dates, never timestamps: a
pay date passed with a time component doesn't shift the resolved
period). A pay date that's neither the 7th nor the 22nd throws,
deliberately stricter than Source A's own silent day≤15/>15 fallback
guess (`docs/payroll/legacy-findings.md` §5).

**`period_number` (1–24) is derived from the pay date's own calendar
position** (`(month-1)*2 + (day===22 ? 2 : 1)`), never a persisted
incrementing counter. This is a direct, deliberate fix for a real bug
found in Source B: its `period_number` was `last.period_number + 1`,
sequential and independent of the calendar, which is exactly what let
its stored `period_number`/`pay_date` pairs drift out of sync in the
real data (`docs/payroll/legacy-findings.md` §5, and see the
Discrepancy Log for what that drift did to Employee A's own first four
periods). Computing it from the date instead makes that entire class
of bug structurally impossible — there is no counter to drift.

## Void-and-reissue, never an in-place edit

A saved `Paystub` is a financial record — Financial tier, and never
edited in place. Correcting one means voiding it
(`->deleteWithReason($reason)`, required by the Financial-tier
deletion-reason guard) and generating a replacement.
`Modules\Paystubs\Services\PaystubGenerationService` detects a voided
sibling for the same `(user_id, pay_date, tax_year)` automatically and
links the new row's `reissue_of_paystub_id` back to it — a regenerate-
after-void is never a silent, untraceable do-over; the preview page
marks it plainly before confirmation, and the detail page cross-links
both directions. The uniqueness constraint itself
(`paystubs_employee_period_unique`) is a hand-rolled active-only
composite index, the same shadow-column technique
`work_hours`/`schedules` already use — a naive unique index would
block reissue outright, since a soft-deleted row still occupies its
key under ordinary SQL uniqueness semantics.

## A cross-cutting bug this module's own tests caught, fixed once for every Financial-tier model

Building the reissue-atomicity test surfaced a real, previously-latent
bug in `Modules\Core\Listeners\AuditEloquentEvents`: its Financial-tier
transaction wrapping (`DB::beginTransaction()` on `saving`, `DB::commit()`
on `saved`) never closes if the save fails in between — Eloquent has no
"this save failed" event to hook, so a failed write silently left the
connection's transaction depth desynced from what a caller's own
`DB::transaction()` expected, breaking atomicity on rollback for *any*
Financial-tier model, not just paystubs. Fixed once, centrally, in
`Modules\Core\Support\TransactionSafetyNet` (wraps
`Modules\Core\Models\Model::save()` and
`Modules\Core\Concerns\SoftDeletes::delete()`/`restore()`) rather than
patched locally in this module — every other Financial-tier model in
the app (`WorkHour`, `DailyEntry`, `FuelVolumeEntry`, …) was silently
exposed to the same risk before this fix.
