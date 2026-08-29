# Legacy payroll findings

Phase 0 reconnaissance for the Paystubs module. Every finding below cites
a file path and line range in one of the two legacy sources named in the
brief:

- **Source A** — `/Users/ash/Documents/Locals/hello-deer-panel/app/public`
  (Laravel 12 API + a separate React 19 SPA in `front-end/`, not Inertia)
- **Source B** — `/Users/ash/Documents/Locals/hello-deer-apps/payroll`
  (Node.js/Express + EJS + MySQL — **not** Laravel, despite living in a
  sibling directory to this portal)

Anything not traceable to a cited line is listed under **Open Questions**,
not asserted as fact.

**Discrepancy Log** (added during Phase 3, when the ported calculator was
run against these fixtures): see the bottom of this document.

---

## 0. The most important finding: there are three payroll systems, not two

The brief names Source B as "the authority on tax math." That instruction
is followed throughout this document for the tax formulas themselves. But
reconnaissance turned up a structural fact the brief couldn't have known
going in, and it changes what "authority" means here — **read this
section before anything else.**

Source A has its own, currently-wired-up, persisted payroll system,
entirely separate from both the ad-hoc HTML-print flow the brief pointed
at and from Source B's Node app:

- A `payrolls` table (`hello-deer-panel/app/public/database/migrations/
  2025_11_14_103649_create_payrolls_table.php:14-70`) — regular/stat/
  overtime hours+rate+current+YTD, CPP-employee current+YTD, EI-employee
  current+YTD, **`fit_current`/`fit_ytd`** (federal income tax only —
  **no CPP2 column, no provincial/Alberta tax column at all**), vacation
  earned/paid current+YTD, net pay, `payment_date`, soft-deletes.
- `App\Models\Payroll` (`app/Models/Payroll.php:1-87`) — plain model,
  every money field `decimal:2`, no computed accessors.
- `PayrollController` (`app/Http/Controllers/PayrollController.php`) —
  `store()` (lines 49-99) and `bulkStore()` (104-159) validate every
  field as **`nullable|numeric`** and do `Payroll::create($request->
  all())` / `Payroll::create($payrollData)` verbatim. **No tax
  calculation happens anywhere in this controller** — it is pure
  storage for numbers computed somewhere else.
- `PayrollReportController` (`app/Http/Controllers/
  PayrollReportController.php:1-168`) is that "somewhere else": `upload()`
  (34-58) accepts a **PDF file upload** ("Upload a payroll report PDF"),
  `process()` (72-106) runs it through `App\Services\PayrollPdfParser`
  (`app/Services/PayrollPdfParser.php`, a generic regex/text-extraction
  wrapper around `smalot/pdf-parser`, no reference to any named payroll
  provider anywhere in the file), and `matchEmployees()` (111-148)
  fuzzy-matches parsed names against `Employee`/`User` records by
  substring match on `full_legal_name`/`preferred_name`.
- Staff-facing routes read from this same table:
  `routes/api.php:230-231` (`/staff/pay-stubs`, `/staff/pay-stubs/{id}`
  → `PayrollController::myPayStubs`/`myPayStub`), consumed by
  `front-end/src/pages/StaffPayStubsListPage.tsx` and
  `StaffPayStubDetailPage.tsx`. Admin-facing CRUD is
  `routes/api.php:234-240` (`/payrolls/*`, including `with-trashed`,
  `restore`, `force-delete`, `email`).

**What this means:** the numbers Hello Deer employees actually see as
their pay stubs (`/staff/pay-stubs`) come from **PDF uploads of an
external, real, currently-in-use payroll provider's output**, parsed
and hand-matched to employee records — not computed by either app's own
code. Source A's `generatePayStubs()`/`generateWorkHourReport()` (the
methods the brief pointed at, §2 below) and Source B's `lib/t4127.js`
engine are **both separate from that real pipeline**:

- `generatePayStubs()` (Source A) hardcodes `ytdCPP = 0`, `ytdEI = 0`,
  `ytdFederalTax = 0` and fakes YTD as `$totalEarnings * 24`
  (`EmployeeController.php:716-720,760,766,772,778,784`, quoted in full
  in §2) — it has never tracked a real running YTD balance and cannot
  be a system of record.
- Source B (`hello-deer-apps/payroll`) has a real, persisted, correctly
  cascading YTD (§3) and is a plausible from-scratch reimplementation of
  the tax math — but nothing in either repo confirms it has ever been
  used to actually pay a real employee, and its own 25 stored rows show
  signs of being test data, not production history (§4).

This document still extracts Source B's math in full, per the brief's
explicit instruction — but **whether Source B's math has ever been
validated against the real, external provider's actual output is
unknown and is the single biggest open question this phase surfaces**
(see Open Questions, item 1). Nothing here should be read as confirming
Source B is production-accurate; it's the most complete *reference
implementation* available, extracted faithfully.

---

## 1. Hours

### Raw punches → period totals

- Units: **decimal hours**, not minutes. `WorkHour.total_hours` is cast
  `decimal:2` (`app/Models/WorkHour.php:27`).
- Computed at entry time as `diffInMinutes / 60`:
  `WorkHourController.php:59` (`store()`) and `:109` (`bulkStore()`,
  identical formula) and again at `:175` (`update()`).
- No explicit rounding step beyond the `decimal:2` cast and a display-
  time `round($totalHours, 2)` in the report builders
  (`EmployeeController.php:602`, `:698`). No 15-minute/6-minute punch
  rounding anywhere.
- Totalling for a period is a plain `sum('total_hours')` over
  `WorkHour` rows `whereBetween('date', [start, end])`
  (`EmployeeController.php:588-592`, `:694-698`).

### Overtime

Two different, mutually inconsistent answers exist, from two different
code paths that both claim to be "the" pay-stub generator:

- **`generateWorkHourReport()`** (the endpoint actually reachable from
  the work-hour-report page the brief named) has **no overtime concept
  at all** — `total_hours * hourly_rate`, flat (`EmployeeController.php:
  592-593`).
- **`generatePayStubs()`** (a sibling endpoint, §0 above — not
  confirmed to be in real use) computes a **dynamic weekly-40-hour
  threshold scaled to the period length**: `$regularHoursThreshold =
  ($periodStart->diffInDays($periodEnd) + 1) / 7 * 40`
  (`EmployeeController.php:683-685`), then `regularHours = min(total,
  threshold)`, `overtimeHours = max(0, total - threshold)`, overtime
  paid at **1.5×** (`:702-705`). This is not the daily-over-8h or
  weekly-over-44h Alberta ESA basis — it's a semi-monthly-period-scaled
  40h/week approximation, unique to this one prototype method.
- **Source B's production form** (`routes/payroll.js`, the route that
  actually inserts `payroll_records` rows) has **no overtime field or
  concept whatsoever** — `hours` is a single number typed by the admin
  (`routes/payroll.js:89-93,140`), multiplied flat by `hourly_rate`.

### Statutory holiday pay

Present only as a hardcoded-zero placeholder in the unconfirmed
`generatePayStubs()` path: `$statHolidayHours = 0; // This would be
calculated based on actual stat holidays` (`EmployeeController.php:
708-709`). Absent entirely from Source B and from
`generateWorkHourReport()`.

### Vacation pay

- **Source B (production form):** paid out **each period**, not
  accrued — an `include_vacation` checkbox, `vacationPay =
  regularPay * 0.04` when checked, `0` otherwise
  (`routes/payroll.js:141`), added straight into `grossPay` and taxed
  with everything else (`:142`). No separate accrued balance is
  tracked anywhere in `payroll_records` (schema has `vacation_pay`
  per-period only, no accrual column — `db/schema.sql:46`).
- **`generatePayStubs()` (unconfirmed path):** computes `vacationPay =
  (regularPay + overtimePay) * 0.04` as an "earned" figure separate
  from a `vacationPaid` that's hardcoded to `0`
  (`EmployeeController.php:711-712,740-741`) — an accrued-vs-paid
  distinction that exists in this one prototype and nowhere else.

### Overnight shifts

**No handling exists in Source A at all.** `WorkHourController::store()`
validates `end_time` with `after:start_time` on the same `date`
(`WorkHourController.php:40`); `bulkStore()` explicitly rejects
`$endTime->lte($startTime)` (`:104-107`, "End time must be after start
time"). A shift crossing midnight cannot be entered as a single row in
this system — it would need to be split into two rows (one ending at
23:59/00:00, one starting at 00:00) by whoever enters it, and nothing
in the code does that automatically. **This conflicts with this
portal's own rule that an overnight shift belongs to its start date**
(`Modules\Employee\Contracts\ScheduleHoursReader`, confirmed during
Phase 0 codebase scoping) — Source A simply has no equivalent concept
to compare against. Flagged per the brief's explicit instruction to
flag loudly.

---

## 2. `generatePayStubs()` — quoted in full for the record

Because this method is the only place overtime/vacation/stat-holiday
logic exists anywhere in Source A, and because §0 establishes it is
**not** a confirmed system of record, its exact mechanics are quoted
here rather than paraphrased, so nothing is lost if it turns out to be
irrelevant — or turns out to matter more than currently believed.

`EmployeeController.php:633-834` (`generatePayStubs`):

- Period derivation (658-679): identical 22nd/7th logic to
  `generateWorkHourReport()` — see §5 for period math specifically.
- CPP: `$cppRate = 0.0595; $cppBasicExemption = 3500; $cppMaxEarnings =
  68500; $cppContribution = min(max(0, $totalEarnings - ($cppBasicExemption
  / 24)), $cppMaxEarnings / 24) * $cppRate` (723-726). Note this is
  structurally different from Source B's formula (§3) — it takes
  `min(exemption-adjusted earnings, maxEarnings/24)` *then* multiplies
  by the rate, rather than capping the *contribution* against
  remaining YTD room. It also has no YTD input at all — `ytdCPP` is
  hardcoded to `0` on every call (718).
- EI: `$eiRate = 0.0166; $eiMaxInsurableEarnings = 63200; $eiContribution
  = min($totalEarnings, $eiMaxInsurableEarnings / 24) * $eiRate` (728-730).
  Same shape of issue — caps period earnings against a per-period max,
  not remaining annual room.
- Federal tax: delegates to `calculateFederalTax($totalEarnings * 24)`
  (733, method starts line 839, not fully reproduced here since it is
  superseded by Source B's fuller CRA-formula implementation and this
  path is unconfirmed to be live) — annualizes by flatly multiplying
  the *single period's* earnings by 24, which silently assumes every
  period in the year is identical to this one.
- YTD: `$ytdEarnings = $totalEarnings * 24` (717), `$ytdCPP = 0; $ytdEI
  = 0; $ytdFederalTax = 0` (718-720) — **hardcoded**, never read from
  or written to persistent storage. This confirms §0's conclusion that
  this method cannot be a real system of record: it cannot know a real
  employee's actual YTD position.
- Rates used (CPP 5.95% / exemption $3,500 / max $68,500; EI 1.66% /
  max insurable $63,200) do not match Source B's 2026 constants
  (CPP1 max contribution $4,230.45 implies a different max pensionable
  earnings; EI rate 1.63% / max premium $1,123.07) — consistent with
  these being two independently-maintained, differently-vintaged
  approximations rather than the same authority. See Open Questions.

---

## 3. Tax and deductions (Source B — `lib/t4127.js`, the designated authority)

All of this is `hello-deer-apps/payroll/lib/t4127.js` (150 lines) unless
noted. Header: *"CRA T4127 Payroll Deductions Formulas — 122nd Edition
(2026), Province: Alberta, Frequency: Semi-monthly (PP = 24)"* (lines 3-6).

### Constants (lines 9-44)

| Constant | Value | Line |
|---|---|---|
| `PP` (pay periods/year) | 24 | 9 |
| `CPP1_RATE` | 5.95% | 10 |
| `CPP1_BASE_RATE` (for K2/K2P credits) | 4.95% | 11 |
| `CPP1_MAX_CONTRIBUTION` | $4,230.45 | 12 |
| `CPP1_MAX_BASE_CREDIT` | $3,519.45 | 13 |
| `CPP1_BASIC_EXEMPTION` | $3,500.00 (annual) | 14 |
| `CPP2_RATE` | 4% | 16 |
| `CPP2_LOWER_THRESHOLD` | $74,600.00 | 17 |
| `CPP2_UPPER_THRESHOLD` | $85,000.00 | 18 |
| `CPP2_MAX_CONTRIBUTION` | $416.00 | 19 |
| `EI_RATE` | 1.63% | 21 |
| `EI_MAX_PREMIUM` | $1,123.07 | 22 |
| `FEDERAL_CR` (federal credit rate) | 14% | 24 |
| `ALBERTA_CR` (Alberta credit rate) | 8% | 25 |
| `ALBERTA_BPA` (flat, not income-tested) | $22,769.00 | 26 |
| `FEDERAL_CEA` (Canada Employment Amount cap) | $1,501.00 | 27 |

Federal brackets (29-35) and Alberta brackets (37-44) are marginal-rate
tables with a `K` subtraction constant per bracket (standard T4127
Option 1 formula shape: `tax = rate*income - K`).

**⚠️ Confirmed live bug, not merely "suspected"** — the Alberta bracket
table's third row is `{ threshold: 185111, rate: 122, K: 4309 }` (line
40, with its own inline comment *"// Sources indicate 0.12 rate"*).
This was verified by directly executing the function (not inferred):
for any employee whose *annualized* income falls between $154,259 and
$185,111, `applyBrackets()` (line 58-62) selects this row and computes
`122 * income - 4309`, e.g. an $8,500/period employee at
`annualizedIncome = 166,355.04` produces `provincialTax =
845,367.21` **per period** and `netPay = -840,150.12` (reproduced
2026-08-27 by running `calculatePayroll({grossPay: 7000, ytdGrossPrev:
0, periodNumber: 1})` directly against this file — see
`docs/payroll/fixtures/boundary-conditions.md`). None of the 25 real
`payroll_records` rows (§4) have an annualized income anywhere near
this range — hourly rates of $15–$25 across 40–99 hrs/period top out
around $43,200/year — so **the bug has not yet produced a bad real
paystub, but would immediately if any employee's income ever entered
that bracket.** Do not port `rate: 122` — but do not silently
"correct" it to `0.12` either without the user's explicit sign-off,
since that number is unverified against any external CRA table in
either repo. See Open Questions.

### Rounding

**Rounds at nearly every intermediate step**, not once at the end —
`round2()` (`n => Math.round((n + Number.EPSILON) * 100) / 100`, lines
47-49, standard half-up-to-cents) is called on: `gross` (76), `cpp1`
(81), `ei` (85), `f5a` (89), `ytdGrossCurrent`/`A` (93-94),
`annualBaseCpp`/`annualEi` (97-98), inside `applyBrackets()` itself
(61), `K1_fed`/`K2_fed`/`K4_fed`/`fedAnnual`/`federalTax` (102-106),
`K1P`/`K2P`/`K5P`/`provAnnual`/`provincialTax` (110-118),
`ytdCpp2Target`/`cpp2` (124-125), `totalDeductions`/`netPay` and every
YTD output field (128,138-144). **This directly conflicts with the
brief's Phase 3 instruction to "round once, at the documented point the
legacy system rounds"** — there is no single documented rounding point
in this source; it rounds to the cent after essentially every
arithmetic operation. Flagged per the brief's own instruction to call
out a conflict explicitly rather than pick one silently. See Open
Questions.

### Order of operations (`calculatePayroll()`, lines 65-149)

1. Round gross pay (76).
2. **CPP1 & EI**, both periodic, both capped against *remaining YTD
   room* (not a flat per-period max): `cpp1 = min((gross - $145.83) *
   5.95%, CPP1_MAX_CONTRIBUTION - ytdCpp1Prev)` (80-84); `ei =
   min(gross * 1.63%, EI_MAX_PREMIUM - ytdEiPrev)` (85). The $145.83
   basic exemption is the annual $3,500 exemption divided by 24 and
   truncated to 2 decimals by hand — comment says *"Drop 3rd digit"*
   (79) — i.e. **not** `round2(3500/24)` (which would be $145.83 exactly
   here, but the comment signals this was a manual/hardcoded
   truncation choice, not a formula, worth reproducing exactly as a
   literal constant rather than a derived one).
3. **CPP Enhancement Factor F5A** (87-89): `f5a = cpp1 * (0.01 /
   0.0595)` — reduces the income figure used for tax annualization
   below.
4. **Annualize** (91-94): `A = (gross - f5a) * 24`. This annualized
   figure `A`, not the raw period gross, is what every tax-bracket
   lookup below operates on.
5. **Tax credit inputs from CPP/EI at the *base* rate** (96-98):
   `annualBaseCpp = min(CPP1_MAX_BASE_CREDIT, 24 * cpp1 * (0.0495 /
   0.0595))`, `annualEi = min(EI_MAX_PREMIUM, 24 * ei)`.
6. **Federal tax** (100-106): bracket lookup on `A` minus three
   credits (K1 = BPAF×14%, K2 = (annualBaseCpp+annualEi)×14%, K4 =
   min(A, $1,501)×14%), floored at 0, divided by 24.
   - `getBPAF()` (51-56) is income-tested: full $16,452 credit base
     when `A ≤ $181,440`, phasing straight down to $14,829 at
     `A ≥ $258,482`, linear in between (`16452 - (A-181440) *
     (1623/77042)`).
7. **Alberta tax** (108-118): bracket lookup on `A` minus K1P (flat
   BPA×8%), K2P ((annualBaseCpp+annualEi)×8%), and a supplemental
   credit K5P = `max(0, (K1P+K2P - $4,896.00) * 0.25)` — this $4,896
   threshold has no comment explaining its source, unlike most other
   constants in this file (which cite bracketed `[N]` T4127 references
   — see Open Questions). Floored at 0, divided by 24.
8. **CPP2** (120-126) — computed *last*, and via a materially different
   mechanism than CPP1/EI's "remaining room" cap: it targets a
   *prorated annual amount* rather than capping a period charge
   directly. If `A > $74,600`: `cpp2Base = min($85,000, A) - $74,600`;
   `ytdCpp2Target = min($416, cpp2Base * 4%) * (periodNumber / 24)`;
   `cpp2 = max(0, ytdCpp2Target - ytdCpp2Prev)`. In other words, CPP2
   assumes the employee's annualized income is representative all year
   and charges roughly `1/24` of the eventual annual CPP2 liability
   each period, catching the actual running total up to that
   proration — not simply "charge until you hit $416 total." Confirmed
   empirically: `grossPay: 3600, ytdGrossPrev: 39600, periodNumber: 12`
   → `cpp2 = 58.00`, `ytdCpp2 = 208.00` (exactly half of the $416 max,
   matching period 12 of 24) — see
   `docs/payroll/fixtures/boundary-conditions.md`.
9. `totalDeductions = cpp1 + cpp2 + ei + federalTax + provincialTax`
   (128); `netPay = gross - totalDeductions` (138).

**Base**: every deduction is computed off the *same* `gross` figure
(CPP1/EI directly; federal/provincial/CPP2 off the annualized `A`
derived from `gross`) — there is no cascading "tax the earnings-after-
CPP" style base here; CPP1's own exemption-adjusted figure only feeds
into `A` (via `f5a`), not into the federal/provincial tax base
directly beyond that one adjustment.

### YTD-cap behaviour, confirmed by direct execution

CPP1 and EI cap to **exactly the remaining room**, verified rather than
inferred:
- `ytdCpp1Prev: 4200` (of the $4,230.45 max), `grossPay: 5000` →
  `cpp1 = 30.45` (= `4230.45 - 4200`, not the formula's uncapped
  `(5000-145.83)*5.95% = 288.82`).
- `ytdEiPrev: 1100` (of the $1,123.07 max), `grossPay: 5000` →
  `ei = 23.07` (= `1123.07 - 1100`).

Both reproduced 2026-08-27; full input/output pairs in
`docs/payroll/fixtures/boundary-conditions.md`.

### YTD is a caller-supplied input, never looked up internally

`calculatePayroll()` takes `ytdGrossPrev`/`ytdCpp1Prev`/`ytdCpp2Prev`/
`ytdEiPrev`/`ytdFedTaxPrev`/`ytdProvTaxPrev`/`periodNumber` as plain
parameters (65-74) and never queries a database itself — the caller
(`routes/payroll.js`) is responsible for reading the prior period's row
and passing its YTD columns in. This matches the brief's own Phase 3
requirement exactly (YTD as caller input, not calculator-internal
lookup) and is the one place this legacy engine's shape can be copied
directly rather than just its formulas.

### Other deductions

None. No union dues, advances, garnishments, or employer-side amounts
appear anywhere in `t4127.js`, `payroll_records`' schema, or the
`payrolls` table (Source A) beyond the fields already listed.

### Tax year / constants versioning

**Not versioned at all** — module-level `const`s, one hardcoded set,
no config file, no database table, no year parameter. Three different
vintage labels exist for the *same* code in the same repo:
`package.json`'s description says *"CRA T4127 2025"*; `lib/t4127.js`'s
own header comment says *"122nd Edition (2026)"* (line 4); `db/
schema.sql`'s header comment says *"CRA T4127 2025"* (line 1); and the
UI hint text in `views/payroll/new.ejs` (lines ~81-87) shows yet a
*third* set of numbers (EI 1.64%/max $1,077.48, CPP max $4,034.10,
CPP2 max $424.00, Federal BPA $16,129, Alberta BPA $21,003) that match
**none** of the constants actually in `lib/t4127.js` — that hint text
is stale display copy, not consumed by the calculator, and should not
be mistaken for a second source of truth. The numbers the *code*
actually implements are the ones tabulated above. Which calendar tax
year these numbers are genuinely correct for is not independently
verifiable from this repo alone — see Open Questions.

### Tax year = year of pay date, confirmed

`routes/payroll.js:119`: `const payYear = new Date(pay_date)
.getFullYear();` — the year stored on every record is derived directly
from `pay_date`, with no reference to the period it covers. This
directly confirms the brief's stated rule (a pay date on 7 Jan of year
Y+1, covering December of year Y, is a year-Y+1 record) as the
*actual* legacy behaviour, not merely the intended one.

---

## 4. Golden fixtures — and a data-integrity caveat

`payroll_db` (live MySQL instance backing Source B, reachable via its
own `.env`: `root@localhost:3306`, no password) has 4 employees and 25
`payroll_records` rows, all `pay_year = 2026`.

**⚠️ This data shows clear signs of being test/seed data, not genuine
payroll history, and should be treated accordingly:**

- Employee id 3 is named **"Vansh Payroll"** — not a plausible real
  employee name (and "Vansh" also appears as the example name baked
  into `PayrollPdfParser.php`'s own name-matching regex, `app/Services/
  PayrollPdfParser.php:73-77`, in Source A — almost certainly the
  developer's own name used as a placeholder throughout).
- For employee id 1, `period_number` does **not** track `pay_date`
  monotonically: period 3's `pay_date` (2026-03-16) is *earlier* than
  period 2's (2026-03-26); periods 2, 4, 5, 6, 7, 8, 9, 10, and 11 all
  share the **identical** `pay_date` of 2026-03-26 — eight or more
  "different periods" on one calendar date is not possible under a
  real semi-monthly schedule (two dates per month, ever).
- Every row for employee 1 in periods 1–8 has `vacation_pay = 0.00`
  despite `regular_pay = 0.00` too (the `regular_pay`/`vacation_pay`
  columns appear unpopulated/zero for the earliest periods, only
  starting to populate correctly from period 9 onward) — consistent
  with these rows being entered while the form/schema was still being
  built out, not real payroll runs.

Given this, the fixtures below are recorded **faithfully or not at
all** — every figure is exactly what's stored, to the cent — but they
are presented as **"what the reference implementation outputs given
these inputs,"** not as validated real-world payroll history. Per your
answer on Phase 0 scope, employee names are pseudonymized (Employee A/
B/C/D by ascending `employee_id`); every dollar figure, rate, and YTD
number is reproduced exactly as stored.

Two fixture files:

- **`docs/payroll/fixtures/employee-sequences.md`** — the full ordered
  sequence of stored periods for Employee A (17 periods) and Employee D
  (6 periods), since each period's YTD depends on the previous one in
  the same sequence; Employees B and C each have a single period
  (their first). This is all 25 rows, pseudonymized, verbatim.
- **`docs/payroll/fixtures/boundary-conditions.md`** — five inputs run
  directly against `lib/t4127.js`'s own `calculatePayroll()` (not a
  reimplementation) to observe CPP1-cap, EI-cap, CPP2-threshold-
  crossing, CPP2-mid-year, and the Alberta-bracket-bug behaviour that
  no real stored row reaches. These are labelled **synthetic** — they
  are the authoritative source's own code answering a question its 25
  real rows never ask, not a guess about what it *should* do.

No row in the real data approaches the CPP1 max ($4,230.45 — highest
YTD reached is $818.21, Employee A period 17), the EI max ($1,123.07 —
highest YTD reached is $264.72, same employee/period), or the CPP2
lower threshold ($74,600 annualized — no employee's pay rate gets
close). **The brief's requirement for a real fixture where an annual
maximum was "in play" cannot be satisfied from real data as it exists
today** — see Open Questions.

---

## 5. Pay period / pay date mapping

- **Source A** (`getPayDays()`, `EmployeeController.php:442-528`, and
  the identical period-derivation block repeated in both
  `generateWorkHourReport()` at 556-579 and `generatePayStubs()` at
  656-679): implements exactly the 22nd→1st-15th /
  7th→16th-end-of-previous-month rule the brief describes, plus a
  same-shape "fallback" branch for any *other* day-of-month
  (`:567-579`) that treats ≤15 as belonging to a 7th-style period and
  >15 as belonging to a 22nd-style period. Since `getPayDays()` only
  ever *offers* the 22nd and 7th as selectable dates (`:462,465`), this
  fallback branch appears unreachable through the normal UI — it only
  matters if a pay date is ever submitted directly via the API without
  going through `getPayDays()`'s picker.
- **Source B**: the *calculator* (`lib/t4127.js`) never derives a
  period from a date at all — `periodNumber` is a caller-supplied
  integer. The *route* (`routes/payroll.js:127`) sets it purely
  sequentially — `periodNumber = last.period_number + 1` (capped at 24,
  `:129`) — with **no relationship to the calendar `pay_date` at all**.
  Two consequences: (1) if an admin ever enters periods out of
  calendar order (as the real data in §4 suggests happened), the
  `period_number` sequence and the actual pay-date calendar drift out
  of sync with no correction mechanism; (2) the CPP2 proration formula
  (§3, step 8) depends on `periodNumber` being an accurate 1–24
  position in the year, so if the sequence has drifted, CPP2 amounts
  for affected periods would already be wrong in the stored data — not
  verifiable further from static code alone.
- A **display-only** period-range string (independent of both of the
  above, used purely for the printed pay stub) is computed a *third*
  way directly in the template: `views/payroll/detail.ejs:70-81`
  splits on `day ≤ 15` vs `> 15` of `pay_date` — this is the exact
  22nd/7th rule, but re-derived inline in the view rather than sharing
  either backend's logic, so it is a third independent implementation
  of the same rule with its own chance to drift from the other two.

---

## 6. Paystub document — fields, in order

Source B's `views/payroll/detail.ejs` (200 lines) is the only genuine
persisted-record paystub document across both sources (Source A's
`generatePayStubs()` output is unconfirmed to be real, §0/§2; Source
A's real `/staff/pay-stubs` UI reads from a table populated by external
PDF import, not generated by either app's own template). Fields, in
document order:

1. Header: company legal name *"The Deer Hub Convenience Inc."*, trade
   name *"Traded as Hello Deer!"*, address *"140 Erickson Dr, Red Deer
   T4R 2C3"* (lines 24-26); "Pay Stub" label + record `id` as the stub
   number (`#<%= record.id %>`, no separate numbering scheme — the
   database auto-increment primary key *is* the paystub number) (28-31).
2. Employee block (36-58): name (`first_name last_name`), **SIN shown
   masked as `***-***-{last4}`** (only rendered `if
   (record.sin_last4)`, i.e. absent entirely for the two employees with
   no SIN on file rather than showing a placeholder) (42-47), Province
   (hardcoded "Alberta", 49-50), address (52-57, conditional on
   presence).
3. Pay period block (59-88): Pay Date (`YYYY-MM-DD`, parsed via
   `getUTC*()` — note: **UTC**, not Alberta local time, worth flagging
   given this portal's no-UTC-anywhere rule), Period range (computed
   inline per §5), Frequency (hardcoded "Semi-monthly").
4. Earnings (91-107): "Regular Hours (`H` hrs @ `$rate`)" → amount;
   "Vacation Pay (4%)" (conditional, only if `vacation_pay > 0`); Gross
   Pay total.
5. Deductions — This Period (111-138): CPP; CPP2 (conditional, only if
   `> 0`); EI Premium; Federal Income Tax; Alberta Provincial Tax;
   Total Deductions.
6. Year-to-Date Totals (141-173), side by side with the current-period
   deductions block: YTD Gross; YTD CPP; YTD CPP2 (conditional); YTD
   EI; YTD Federal Tax; YTD Alberta Tax; YTD Total Deductions (summed
   inline in the template itself, not a stored column).
7. NET PAY (176-180), large/bold.
8. Notes (182-186, conditional, free text).
9. A "Delete This Record" action, restricted in the UI copy to "Only
   the most recent pay period for this employee" (190-197) — enforced
   server-side too (`routes/payroll.js:338-359`, an actual `DELETE FROM
   payroll_records` **hard delete**, no soft-delete column exists on
   this table at all, and no audit trail of any kind).

**Paystub numbering**: none beyond the raw auto-increment `id`
(confirmed above) — no per-employee, per-year, or sequential-by-period
numbering scheme exists in either source.

---

## OPEN QUESTIONS

Ranked roughly by how much they could change the shape of later phases.

1. **Which of the three systems (§0) reflects Hello Deer's real,
   current payroll practice — or does none of them?** Source A's
   `payrolls` table is populated from PDF uploads of an external
   provider's output; Source B is a from-scratch reimplementation with
   no confirmed link to that provider or to any real pay run; Source
   A's `generatePayStubs()` is demonstrably not a system of record
   (hardcoded-zero YTD). If there's a real external payroll provider in
   use today, its actual output (a real, current pay stub) would be a
   far stronger validation source than anything found in these two
   repos — worth asking directly rather than inferring further from
   code.
2. **Is Source B's tax math CRA-accurate for any confirmed calendar
   year?** The file claims 2026 T4127 122nd edition; `package.json`,
   `db/schema.sql`, and the UI hint text in `new.ejs` each claim a
   different year or show different numbers. Nothing in either repo
   independently confirms any of these constants against a published
   CRA table. Per the brief's own top rule, this document does not
   attempt to "reasonably assume" which set is correct — it stops here.
3. **The Alberta bracket `rate: 122` bug** (§3): is it: (a) fixed
   during Phase 3 in the ported PHP engine as an obvious typo for
   `0.12`, sourced from an actual current CRA Alberta table the user
   can point to; or (b) reproduced verbatim (with a loud comment) since
   this document cannot independently verify `0.12` is correct either?
   Recommend (a) but only with an external, cited CRA source for the
   correct rate — not "it's obviously 0.12."
4. **No real fixture reaches a CPP/EI/CPP2 annual maximum** (§4). The
   `boundary-conditions.md` fixtures are the authoritative engine's own
   output on synthetic inputs, not real history. Is that an acceptable
   substitute for the brief's "must include a real paystub with a cap
   in play" requirement, given no such real paystub exists in either
   source?
5. **TD1 / claim codes are not stored anywhere.** Neither
   `employees` (Source B) nor `Employee`/`employee_confidential`
   (portal) has a claim-code or TD1-basic-personal-amount-override
   field; Source B applies the same flat `ALBERTA_BPA`/federal BPAF
   formula to every employee regardless of their actual TD1 elections.
   Does Hello Deer collect TD1 forms at all? If not, is applying the
   basic/default claim code to everyone an intentional, accepted
   simplification for this business's size, or a gap to close in the
   new module?
6. **No salaried employees exist in either data model** — `employees`
   (Source B) and `Employee.hourly_rate` (Source A) are both hourly-
   only, confirming decision-register item 3 (salaried scope) can
   likely be answered "hourly only, no salary support needed" — but
   this is an absence-of-evidence inference, not a direct confirmation
   Hello Deer has zero salaried staff today.
7. **Employees hired/terminated mid-period**: no proration logic
   exists in either source (both simply sum whatever `WorkHour`/typed-
   hours rows fall in the date range) — silent by omission, not a
   deliberate documented choice.
8. **Rounding conflict** (§3): the brief's Phase 3 instruction to
   "round once" cannot be satisfied by faithfully reproducing Source
   B's actual behaviour (which rounds at nearly every step). Which
   takes precedence — faithful reproduction of the legacy engine's
   literal output (round-per-step), or the brief's own round-once
   engineering preference (which would very likely produce answers
   that diverge from Source B's by a cent here and there on some
   inputs)? This needs an explicit ruling before Phase 3 starts, since
   it directly affects whether the ported engine can reproduce Source
   B's fixtures exactly.
9. **CPP1's structural difference between the two Source-A "Get pay
   stub" paths and Source B** (§2 vs §3) — was Source A's
   `generatePayStubs()` ever meant to be reconciled with Source B, or
   is it simply dead/abandoned prototype code safe to ignore entirely
   going forward? If the latter, it can be dropped from further
   citation in Phase 1 onward.
10. **The $4,896.00 K5P threshold constant** (`lib/t4127.js:114`) has
    no `[N]`-style citation comment, unlike nearly every other constant
    in the file. Its provenance is unverifiable from the repo alone.
11. **UTC leak in the pay-date display** (`views/payroll/detail.ejs:
    64-66` uses `getUTCFullYear()`/`getUTCMonth()`/`getUTCDate()`) —
    likely harmless for a plain `DATE` column with no time component,
    but worth a deliberate check in Phase 2 that no equivalent UTC
    parsing sneaks into the ported engine, per this portal's own
    no-UTC rule.
12. **`.claude/rules/derived-records.md`, cited repeatedly by the
    brief, does not exist as a file in this repo** (confirmed during
    codebase-conventions scoping, not the legacy sources) — the rule
    it describes is real and embedded in `WorkHours` code comments and
    `cross-module.md`, but the rule file itself needs authoring,
    presumably as part of Phase 8. Not blocking Phase 1, but the Phase
    1 plan should not cite it as if it already exists.

**Resolved during Phase 1/3, recorded here for continuity:**

- Open Question 8 (rounding conflict) — ruled: match Source B exactly,
  round at every step it does. `Modules\Paystubs\Services\
  PayrollCalculator` implements this; see that class's own docblock
  for the full reasoning.
- Alberta bracket bug (§3) — ruled: port the confirmed value (122)
  verbatim, guarded by `Modules\Paystubs\Exceptions\
  ImplausibleTaxRateException` so a real calculation can never
  silently use it. `PayrollRateTable::fromSourceB2026Constants()` and
  `PayrollCalculator::applyBrackets()` implement this.

---

## Discrepancy Log (Phase 3)

Per the brief's own instruction ("if [the golden fixtures] do not
[reproduce to the cent], stop and report the discrepancy with a
breakdown of which figure diverged — do not adjust the fixtures to
match your engine"): running the ported `PayrollCalculator` against
every real row in `docs/payroll/fixtures/employee-sequences.md`
surfaced exactly one discrepancy, confined to one employee's early
periods. **21 of the 25 real periods reproduce exactly to the cent**
against `PayrollRateTable::fromSourceB2026Constants()` (every period of
Employees B, C, D, and Employee A's periods 5-17). **Employee A's
periods 1-4 do not**, and were not adjusted to fit — here is exactly
what diverges and why.

**Period 1 — proven, not just suspected.** The stored EI is $24.42.
This engine (matching Source B's *current* `lib/t4127.js:21`,
`EI_RATE = 0.0163`) computes $24.27 for the same $1,488.75 gross pay.
$1,488.75 × 1.64% = $24.4155 → rounds to exactly $24.42 — matching the
stored figure to the cent, and matching the **stale UI hint text**
already flagged in §3 above (`views/payroll/new.ejs`'s own display
copy still shows "EI 1.64%", never updated after the code changed to
1.63%). This is conclusive: period 1 was computed by an earlier
revision of `lib/t4127.js`, before `EI_RATE` was changed from 0.0164 to
0.0163 — not a defect in this port. Proven directly in
`modules/Paystubs/tests/Feature/PayrollCalculatorFixturesTest.php`
("Employee A period 1…" test), which computes both hypotheses and
shows the 1.64%-rate hypothesis matches exactly while the current-table
hypothesis does not.

**Periods 2-4 — a mathematical impossibility under any single
consistent rate table, not merely "different."** Periods 1 through 5
all share an identical $1,488.75 gross pay. In this formula, federal
and provincial tax are a pure function of gross pay and *that same
period's own* CPP1/EI (never YTD, never period number) whenever the
YTD-based caps aren't binding — and they provably aren't this early
(CPP1 YTD tops out around $400 of a $4,230 cap; EI YTD around $120 of a
$1,123 cap). That makes it mathematically certain that all five periods
must produce **identical** federal and provincial tax under any one
consistent set of constants. The real data instead shows five different
figures for federal tax alone: $106.86, $75.13, $91.00, $90.99, $89.12.
Only the last of these ($89.12, period 5) matches this engine's
current-rate-table output — confirmed by running the calculator fresh
(no YTD carried in at all, since it doesn't affect the outcome this
early) for periods 1-5 and comparing: period 5 alone matches on every
figure. Periods 2-4's federal/provincial drift is not reducible to a
single constant the way period 1's EI is — it most likely reflects
several further edits to `lib/t4127.js`'s federal/provincial constants
across whichever separate sessions entered periods 1 through 4, not one
isolated change. This document does not attempt to reverse-engineer
which constants those were; doing so would be exactly the kind of
invented-rather-than-cited history the brief's top rule warns against.

**What this means going forward:** this fixture data's already-flagged
test/seed-data caveat (§4) is now considerably stronger than "the
period numbering looks off" — the *tax figures themselves* for
Employee A's periods 1-4 are demonstrably not a clean run of any single
version of Source B's engine. Employee A's periods 5-17, and all of
Employees B/C/D, show no such inconsistency and remain fully reliable
as acceptance fixtures. If a future need arises for a *fully* clean,
single-employee, start-to-finish sequence (rather than the first-five-
periods-partial one this data provides), it would need to come from
either a fresh real pay run under the current constants, or continued
reliance on Employee D's own clean 6-period run (also multi-period,
also real, and shows no equivalent inconsistency).
