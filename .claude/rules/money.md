---
paths: "modules/**/*.php, app/**/*.php, **/*.blade.php"
---

# Money conventions

All monetary values in this app are signed integer cents — never a
float, never a `decimal` database column. See CLAUDE.md non-negotiable
#3 and `docs/adr/0003-money-and-audit-trail.md` for the full reasoning
(float rounding is unacceptable for a financial record; a scaled
integer is exact).

- **Storage**: `$table->integer('..._cents')` (or `unsignedInteger` if
  the value genuinely can never be negative — most money fields in this
  app can: a store discount, a penny-rounding adjustment, and a
  reconciler variance are all legitimately negative, so default to
  signed unless you have a specific reason not to). See
  `.claude/rules/migrations.md`.
- **Model**: `Modules\Core\Casts\MoneyCast` on every `*_cents` column's
  `casts()` entry. The attribute then reads/writes as
  `Modules\Core\ValueObjects\Money`, never a raw int — `Money::fromCents()`/
  `fromDollars()`/`zero()` to construct, `->cents()` to get the raw
  integer back, `->add()`/`->subtract()`/`->multiply()` for arithmetic
  (never bare `+`/`-` on the underlying int).
- **View**: `x-form.money` for every editable money field — never a raw
  `<input>`. Its `value` prop is always `Money::toDecimalString()`
  ("18.50", a plain decimal string for form pre-fill), never
  `Money::format()` ("$18.50", a locale-formatted display string) — the
  two are not interchangeable, see that component's own note in
  `.claude/rules/forms.md`.
- **Display**: `Money::format()` for read-only rendering — one function
  produces `$1,234.56` everywhere; never hand-roll `number_format()` or
  string-concatenate a `$` prefix.
- **No arithmetic on money in Blade.** Summing, comparing, or
  formatting several money values in a view is a sign that computation
  belongs on the model (an accessor) or in a service, not in the
  template. The one exception is a *live* client-side total (Alpine,
  computed from form input as the user types) — that's a preview only,
  and the server-side recalculation on save is still authoritative; see
  Daily Data's reconciliation panel (`modules/Entry/resources/js/
  daily-entry-form.js`) for the pattern, including why it intentionally
  duplicates PHP formulas in JS.
- **A computed total is an accessor, not a column**, when the value is
  always fully derived from other columns on the same row (e.g. a
  `total_gst_cents` that's always `fuel_gst_cents + item_gst_cents`).
  Give it a `Attribute::make(get: ...)` accessor, reject it outright in
  the form request (`'total_gst_cents' => ['prohibited']`) if a
  submission could plausibly include it, and never let a controller
  write to it. See `Modules\Entry\Models\DailyEntry` for two worked
  examples (`total_gst_cents`, `loyalty_total_cents`).
- **A reconciler warns, it doesn't block.** When several money fields
  are typed in independently and are *expected* to agree with each
  other (a report's printed total vs. the sum of its own line items,
  e.g.), don't validate that they match — a real-world report
  frequently doesn't, by a few cents of till rounding or a genuine
  discrepancy someone needs to investigate later, and rejecting the
  save would make the discrepancy impossible to record at all. Build a
  reconciler service that reports each check's expected/actual/variance
  and a severity, store the aggregate variance for later reporting, and
  never let it stop a save from succeeding. See
  `Modules\Entry\Services\DailyEntryReconciler` and
  `docs/modules/daily-data.md`.
- **A per-unit price is mills, not cents — this is an amendment to this
  file, not a violation of it.** Canadian pump pricing carries a tenth-
  of-a-cent digit (`$1.459`/L); storing that in cents would silently
  truncate the third decimal on every save, and the error compounds
  across every volume calculation that multiplies by it. `price_per_litre_mills`
  (thousandths of a dollar per litre — `1.459` → `1459`) follows the
  exact same integer-scaled-column/value-object/cast/`x-form.*` shape
  cents does, just at 3 decimal places instead of 2, via
  `Modules\Core\ValueObjects\FuelPrice` +
  `Modules\Core\Casts\FuelPriceCast`. It isn't currency (no `brick/money`
  arithmetic, no locale formatting beyond a plain `$…/L` suffix), so it
  isn't a `Money` instance — see `.claude/rules/quantities.md` for the
  broader "money's rules, extended to any exact scaled quantity" pattern
  this belongs to, and `docs/adr/0003-money-and-audit-trail.md` for why
  `FuelPrice`/`FuelVolume` were built as their own value objects rather
  than forced through `brick/money`.
