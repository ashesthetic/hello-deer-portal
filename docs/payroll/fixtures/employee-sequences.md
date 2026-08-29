# Fixture: real `payroll_records` sequences

Source: live MySQL `payroll_db` backing
`/Users/ash/Documents/Locals/hello-deer-apps/payroll` (Source B),
queried read-only 2026-08-27:

```sql
SELECT employee_id, pay_year, period_number, pay_date, hours, hourly_rate,
       regular_pay, vacation_pay, gross_pay,
       cpp1_employee, cpp2_employee, ei_employee,
       federal_tax, provincial_tax, total_deductions, net_pay,
       ytd_gross, ytd_cpp1, ytd_cpp2, ytd_ei, ytd_federal_tax, ytd_provincial_tax
FROM payroll_records
ORDER BY employee_id, period_number;
```

**Read the data-integrity caveat in `docs/payroll/legacy-findings.md`
§4 before treating these as validated real-world payroll history** —
`period_number` does not track `pay_date` chronologically for Employee
A, and several period_numbers share an identical `pay_date`. Every
figure below is reproduced exactly as stored, to the cent — nothing
here is recalculated or corrected. Names are pseudonymized per the
approved Phase 0 scope (real names: employee_id 1 = "Vansh Cash", 2 =
"Raman Kaur", 3 = "Vansh Payroll", 4 = "Md Nafiul Islam" — the id-3 name
itself is one of the reasons this data is suspected to be test data,
see the findings doc).

All rows: `pay_year = 2026`. All money figures are as-stored 2-decimal
DECIMAL values (Source B has no integer-cents storage — that's a
choice the new engine must make independently, not inherit).

---

## Employee A (`employee_id = 1`) — 17 periods

| Period | Pay date | Hours | Rate | Regular | Vacation | Gross | CPP1 | CPP2 | EI | Fed tax | Prov tax | Total ded. | Net pay | YTD gross | YTD CPP1 | YTD CPP2 | YTD EI | YTD fed | YTD prov |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | 2026-03-22 | 99.25 | 15.00 | 0.00 | 0.00 | 1488.75 | 79.90 | 0.00 | 24.42 | 106.86 | 50.93 | 262.11 | 1226.64 | 1488.75 | 79.90 | 0.00 | 24.42 | 106.86 | 50.93 |
| 2 | 2026-03-26 | 99.25 | 15.00 | 0.00 | 0.00 | 1488.75 | 79.90 | 0.00 | 24.27 | 75.13 | 20.96 | 200.26 | 1288.49 | 2977.50 | 159.80 | 0.00 | 48.69 | 181.99 | 71.89 |
| 3 | 2026-03-16 | 99.25 | 15.00 | 0.00 | 0.00 | 1488.75 | 79.90 | 0.00 | 24.27 | 91.00 | 35.94 | 231.11 | 1257.64 | 4466.25 | 239.70 | 0.00 | 72.96 | 272.99 | 107.83 |
| 4 | 2026-03-26 | 99.25 | 15.00 | 0.00 | 0.00 | 1488.75 | 79.90 | 0.00 | 24.27 | 90.99 | 35.95 | 231.11 | 1257.64 | 5955.00 | 319.60 | 0.00 | 97.23 | 363.98 | 143.78 |
| 5 | 2026-03-26 | 99.25 | 15.00 | 0.00 | 0.00 | 1488.75 | 79.90 | 0.00 | 24.27 | 89.12 | 34.87 | 228.16 | 1260.59 | 7443.75 | 399.50 | 0.00 | 121.50 | 453.10 | 178.65 |
| 6 | 2026-03-26 | 40.25 | 15.00 | 0.00 | 0.00 | 603.75 | 27.25 | 0.00 | 9.84 | 0.00 | 0.00 | 37.09 | 566.66 | 8047.50 | 426.75 | 0.00 | 131.34 | 453.10 | 178.65 |
| 7 | 2026-03-26 | 41.86 | 15.00 | 0.00 | 0.00 | 627.90 | 28.68 | 0.00 | 10.23 | 0.00 | 0.00 | 38.91 | 588.99 | 8675.40 | 455.43 | 0.00 | 141.57 | 453.10 | 178.65 |
| 8 | 2026-03-26 | 41.60 | 15.00 | 0.00 | 0.00 | 624.00 | 28.45 | 0.00 | 10.17 | 0.00 | 0.00 | 38.62 | 585.38 | 9299.40 | 483.88 | 0.00 | 151.74 | 453.10 | 178.65 |
| 9 | 2026-03-26 | 40.25 | 15.00 | 603.75 | 24.15 | 627.90 | 28.68 | 0.00 | 10.23 | 0.00 | 0.00 | 38.91 | 588.99 | 9927.30 | 512.56 | 0.00 | 161.97 | 453.10 | 178.65 |
| 10 | 2026-03-26 | 40.00 | 15.00 | 600.00 | 24.00 | 624.00 | 28.45 | 0.00 | 10.17 | 0.00 | 0.00 | 38.62 | 585.38 | 10551.30 | 541.01 | 0.00 | 172.14 | 453.10 | 178.65 |
| 11 | 2026-03-26 | 40.25 | 15.00 | 603.75 | 24.15 | 627.90 | 28.68 | 0.00 | 10.23 | 0.00 | 0.00 | 38.91 | 588.99 | 11179.20 | 569.69 | 0.00 | 182.37 | 453.10 | 178.65 |
| 12 | 2026-04-07 | 56.00 | 15.00 | 840.00 | 33.60 | 873.60 | 43.30 | 0.00 | 14.24 | 9.52 | 0.00 | 67.06 | 806.54 | 12052.80 | 612.99 | 0.00 | 196.61 | 462.62 | 178.65 |
| 13 | 2026-04-07 | 46.00 | 15.00 | 690.00 | 27.60 | 717.60 | 34.02 | 0.00 | 11.70 | 0.00 | 0.00 | 45.72 | 671.88 | 12770.40 | 647.01 | 0.00 | 208.31 | 462.62 | 178.65 |
| 14 | 2026-04-07 | 56.00 | 15.00 | 840.00 | 33.60 | 873.60 | 43.30 | 0.00 | 14.24 | 9.52 | 0.00 | 67.06 | 806.54 | 13644.00 | 690.31 | 0.00 | 222.55 | 472.14 | 178.65 |
| 15 | 2026-04-07 | 56.00 | 15.00 | 840.00 | 33.60 | 873.60 | 43.30 | 0.00 | 14.24 | 9.52 | 0.00 | 67.06 | 806.54 | 14517.60 | 733.61 | 0.00 | 236.79 | 481.66 | 178.65 |
| 16 | 2026-04-08 | 56.00 | 15.00 | 840.00 | 33.60 | 873.60 | 43.30 | 0.00 | 14.24 | 9.52 | 0.00 | 67.06 | 806.54 | 15391.20 | 776.91 | 0.00 | 251.03 | 491.18 | 178.65 |
| 17 | 2026-04-08 | 56.00 | 15.00 | 840.00 | 0.00 | 840.00 | 41.30 | 0.00 | 13.69 | 5.18 | 0.00 | 60.17 | 779.83 | 16231.20 | 818.21 | 0.00 | 264.72 | 496.36 | 178.65 |

## Employee B (`employee_id = 2`) — 1 period

| Period | Pay date | Hours | Rate | Regular | Vacation | Gross | CPP1 | CPP2 | EI | Fed tax | Prov tax | Total ded. | Net pay | YTD gross | YTD CPP1 | YTD CPP2 | YTD EI | YTD fed | YTD prov |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | 2026-04-07 | 49.75 | 15.00 | 746.25 | 29.85 | 776.10 | 37.50 | 0.00 | 12.65 | 0.00 | 0.00 | 50.15 | 725.95 | 776.10 | 37.50 | 0.00 | 12.65 | 0.00 | 0.00 |

## Employee C (`employee_id = 3`) — 1 period

| Period | Pay date | Hours | Rate | Regular | Vacation | Gross | CPP1 | CPP2 | EI | Fed tax | Prov tax | Total ded. | Net pay | YTD gross | YTD CPP1 | YTD CPP2 | YTD EI | YTD fed | YTD prov |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | 2026-04-07 | 40.00 | 15.00 | 600.00 | 24.00 | 624.00 | 28.45 | 0.00 | 10.17 | 0.00 | 0.00 | 38.62 | 585.38 | 624.00 | 28.45 | 0.00 | 10.17 | 0.00 | 0.00 |

## Employee D (`employee_id = 4`) — 6 periods

| Period | Pay date | Hours | Rate | Regular | Vacation | Gross | CPP1 | CPP2 | EI | Fed tax | Prov tax | Total ded. | Net pay | YTD gross | YTD CPP1 | YTD CPP2 | YTD EI | YTD fed | YTD prov |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | 2026-04-07 | 72.00 | 25.00 | 1800.00 | 0.00 | 1800.00 | 98.42 | 0.00 | 29.34 | 129.39 | 57.88 | 315.03 | 1484.97 | 1800.00 | 98.42 | 0.00 | 29.34 | 129.39 | 57.88 |
| 2 | 2026-04-22 | 64.00 | 25.00 | 1600.00 | 64.00 | 1664.00 | 90.33 | 0.00 | 27.12 | 111.79 | 47.83 | 277.07 | 1386.93 | 3464.00 | 188.75 | 0.00 | 56.46 | 241.18 | 105.71 |
| 3 | 2026-05-07 | 72.00 | 25.00 | 1800.00 | 72.00 | 1872.00 | 102.71 | 0.00 | 30.51 | 138.70 | 63.21 | 335.13 | 1536.87 | 5336.00 | 291.46 | 0.00 | 86.97 | 379.88 | 168.92 |
| 4 | 2026-05-22 | 72.00 | 25.00 | 1800.00 | 72.00 | 1872.00 | 102.71 | 0.00 | 30.51 | 138.70 | 63.21 | 335.13 | 1536.87 | 7208.00 | 394.17 | 0.00 | 117.48 | 518.58 | 232.13 |
| 5 | 2026-06-07 | 64.00 | 25.00 | 1600.00 | 64.00 | 1664.00 | 90.33 | 0.00 | 27.12 | 111.79 | 47.83 | 277.07 | 1386.93 | 8872.00 | 484.50 | 0.00 | 144.60 | 630.37 | 279.96 |
| 6 | 2026-06-22 | 64.00 | 25.00 | 1600.00 | 64.00 | 1664.00 | 90.33 | 0.00 | 27.12 | 111.79 | 47.83 | 277.07 | 1386.93 | 10536.00 | 574.83 | 0.00 | 171.72 | 742.16 | 327.79 |

## Reconciliation notes for Phase 3 acceptance tests

- `net_pay == gross_pay - total_deductions` holds for every row above
  (spot-checked; re-verify programmatically when porting).
- `total_deductions == cpp1_employee + cpp2_employee + ei_employee +
  federal_tax + provincial_tax` holds for every row.
- `ytd_* [period N] == ytd_* [period N-1] + *_this_period [period N]`
  for each employee's own sequence — this is the property Phase 3's
  acceptance tests should walk period-by-period to reproduce, feeding
  each row's own `gross_pay` and the *previous row's* YTD columns into
  the ported engine, exactly mirroring `routes/payroll.js:144-153`'s
  own call shape.
- Employee A periods 1–8 have `regular_pay = 0.00`/`vacation_pay =
  0.00` despite a non-zero `gross_pay` — these columns were evidently
  not being populated yet when those rows were entered (see the
  data-integrity caveat). `gross_pay` is still the correct input to
  feed the calculator for those rows.
