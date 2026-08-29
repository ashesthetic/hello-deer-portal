# Fixture: synthetic boundary-condition runs

**These are not real historical paystubs.** No real employee in
`payroll_db` (see `employee-sequences.md`) ever reaches an annual
maximum or the disputed Alberta bracket. To still verify capping
behaviour and the confirmed bracket bug against something authoritative
rather than a guess, each case below was produced by directly executing
`hello-deer-apps/payroll/lib/t4127.js`'s own exported `calculatePayroll()`
function — the legacy source's own code, unmodified, given
boundary-pushing inputs — not a reimplementation or a hand-derived
expectation.

Reproduction command (run 2026-08-27, Node.js, from the
`hello-deer-apps/payroll` directory):

```js
const { calculatePayroll } = require('./lib/t4127');
calculatePayroll({ /* input, see each case */ });
```

Use these as unit-level assertions on the ported engine's *capping
mechanics and bracket-lookup mechanics specifically* — not as pay-period
fixtures in the same sense as `employee-sequences.md`.

---

## Case 1 — CPP1 within $30.45 of its annual max

**Input:** `{ grossPay: 5000, ytdCpp1Prev: 4200, ytdEiPrev: 0,
ytdGrossPrev: 70000, periodNumber: 20 }`

**Output:**
```json
{
  "grossPay": 5000, "cpp1": 30.45, "cpp2": 346.67, "ei": 81.5,
  "federalTax": 757.14, "provincialTax": 366.82,
  "totalDeductions": 1582.58, "netPay": 3417.42,
  "ytdGross": 75000, "ytdCpp1": 4230.45, "ytdCpp2": 346.67,
  "ytdEi": 81.5, "ytdFederalTax": 757.14, "ytdProvincialTax": 366.82,
  "annualizedIncome": 119877.12
}
```

Confirms: `cpp1` is capped to exactly `CPP1_MAX_CONTRIBUTION (4230.45)
- ytdCpp1Prev (4200) = 30.45`, not the formula's uncapped
`(5000-145.83)*5.95% = 288.82`. `ytdCpp1` lands exactly on the
$4,230.45 max.

## Case 2 — EI within $23.07 of its annual max

**Input:** `{ grossPay: 5000, ytdEiPrev: 1100, ytdGrossPrev: 70000,
periodNumber: 20 }`

**Output:**
```json
{
  "grossPay": 5000, "cpp1": 288.82, "cpp2": 346.67, "ei": 23.07,
  "federalTax": 732.19, "provincialTax": 354.67,
  "totalDeductions": 1745.42, "netPay": 3254.58,
  "ytdGross": 75000, "ytdCpp1": 288.82, "ytdCpp2": 346.67,
  "ytdEi": 1123.07, "ytdFederalTax": 732.19, "ytdProvincialTax": 354.67,
  "annualizedIncome": 118835.04
}
```

Confirms: `ei` is capped to exactly `EI_MAX_PREMIUM (1123.07) -
ytdEiPrev (1100) = 23.07`, not the formula's uncapped `5000*1.63% =
81.50`. `ytdEi` lands exactly on the $1,123.07 max.

## Case 3 — Annualized income just crosses the CPP2 lower threshold

**Input:** `{ grossPay: 3200, ytdGrossPrev: 0, periodNumber: 1 }`

**Output:**
```json
{
  "grossPay": 3200, "cpp1": 181.72, "cpp2": 2.45, "ei": 52.16,
  "federalTax": 359.43, "provincialTax": 174.57,
  "totalDeductions": 770.33, "netPay": 2429.67,
  "ytdGross": 3200, "ytdCpp1": 181.72, "ytdCpp2": 2.45,
  "ytdEi": 52.16, "ytdFederalTax": 359.43, "ytdProvincialTax": 174.57,
  "annualizedIncome": 76067.04
}
```

Confirms: with `annualizedIncome` (76067.04) just above the $74,600
CPP2 lower threshold, a small non-zero `cpp2` (2.45) is charged even
though this is period 1 of 24 — matching the "prorated annual target"
mechanism described in the findings doc (§3, step 8), not a simple
"charge nothing until some period-level threshold."

## Case 4 — CPP2 mid-year, annualized income above the upper threshold

**Input:** `{ grossPay: 3600, ytdGrossPrev: 39600, ytdCpp2Prev: 150,
periodNumber: 12 }`

**Output:**
```json
{
  "grossPay": 3600, "cpp1": 205.52, "cpp2": 58, "ei": 58.68,
  "federalTax": 440.61, "provincialTax": 214.17,
  "totalDeductions": 976.98, "netPay": 2623.02,
  "ytdGross": 43200, "ytdCpp1": 205.52, "ytdCpp2": 208,
  "ytdEi": 58.68, "ytdFederalTax": 440.61, "ytdProvincialTax": 214.17,
  "annualizedIncome": 85571.04
}
```

Confirms: at period 12 of 24 (exactly halfway), with `annualizedIncome`
above the $85,000 CPP2 upper threshold (so `cpp2Base` is capped at
`85000 - 74600 = 10400`), the target YTD is `min(416, 10400*4%) *
(12/24) = 416 * 0.5 = 208.00` — and `cpp2 = 208.00 - ytdCpp2Prev(150) =
58.00` lands exactly on that. `ytdCpp2` output is exactly `208.00`,
i.e. exactly half the $416 annual max at the year's halfway point.

## Case 5 — Alberta bracket bug, confirmed live

**Input:** `{ grossPay: 7000, ytdGrossPrev: 0, periodNumber: 1 }`

**Output:**
```json
{
  "grossPay": 7000, "annualizedIncome": 166355.04,
  "provincialTax": 845367.21, "netPay": -840150.12
}
```
(full output omitted for brevity — `provincialTax` and `netPay` are
the only figures relevant here)

Confirms: `annualizedIncome` (166355.04) falls inside the disputed
bracket range ($154,259–$185,111, `lib/t4127.js:40`), triggering
`rate: 122` instead of the presumed-intended `0.12`. The result
(`provincialTax` in the hundreds of thousands, `netPay` deeply
negative) is unambiguously wrong for any real paystub — this is not a
borderline rounding difference, it is a broken bracket. See Open
Question 3 in the findings doc for how to handle this in the ported
engine.

Three additional gross-pay values were tried to map the bug's actual
trigger range (all with `ytdGrossPrev: 0, periodNumber: 1`):

| Gross pay | Annualized income | Provincial tax | Net pay |
|---|---|---|---|
| 6600 | 156851.04 | 797055.21 | -792104.84 |
| 6800 | 161603.04 | 821211.21 | -816127.48 |
| 7000 | 166355.04 | 845367.21 | -840150.12 |
| 7200 | 171107.04 | 869523.21 | -864172.76 |

All four fall inside the buggy bracket and all four break in the same
way — confirming this isn't an edge-of-range artifact but a broken
bracket across its entire span.
