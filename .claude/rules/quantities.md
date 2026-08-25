---
paths: "modules/**/*.php, app/**/*.php, **/*.blade.php"
---

# Quantity conventions

A non-money quantity that must never drift through float arithmetic —
litres, a price per litre, a dip-stick height — follows the same "never
a float" discipline `.claude/rules/money.md` sets out for cents, and the
same shape: an integer column scaled by a fixed power of ten, a value
object wrapping it, a cast making that transparent on the model, and one
`x-form.*` field for entry. See `docs/adr/0003-money-and-audit-trail.md`
for why `FuelVolume`/`FuelPrice` exist as their own value objects rather
than being forced through `brick/money` (they aren't currency), and
`docs/modules/fuel-volume.md` for the worked example every point below
is drawn from.

- **The scale lives in the column name**, not just in a comment —
  `tc_volume_ml` (thousandths of a litre, i.e. exact millilitres),
  `price_per_litre_mills` (thousandths of a dollar per litre),
  `product_height_mm_tenths` (tenths of a millimetre). A reader should
  never have to open the migration to know what the raw integer means.
- **A value object per unit**, not a raw scaled int passed around loose
  — `Modules\Core\ValueObjects\FuelVolume` (litres, ×1000),
  `Modules\Core\ValueObjects\FuelPrice` (dollars/litre, ×1000),
  `Modules\Core\ValueObjects\ProductHeight` (centimetres, ×100). Each
  wraps a small shared parsing/formatting trait keyed to its own scale
  (`Modules\Core\ValueObjects\Concerns\ScaledThousandths`/
  `ScaledHundredths`) — bcmath-based, exact string parsing, never a
  native float cast. Add a new `ScaledXxx` trait for a new scale rather
  than reaching for a fully generic parameterized one; three concrete,
  readable traits so far have cost less than one generic abstraction
  would have, and each is a two-minute copy of the last.
- **A cast per value object**, same shape as `MoneyCast`: `get()` builds
  the value object from the raw integer, `set()` accepts either the
  value object or a raw decimal string/scalar in the column's own
  display unit. `FuelVolumeCast`, `FuelPriceCast`, `ProductHeightCast` —
  all in `Modules\Core\Casts`.
- **`x-form.quantity` for entry** — a generic scale/prefix/suffix
  scaled-decimal field, for a display unit `x-form.money` (dollars) and
  `x-form.fuel-volume` (litres, 2 decimals, hand-typed daily total) don't
  already cover. See `.claude/rules/forms.md`'s own entry for the
  contract (`value` is always a plain decimal string in the display
  unit — `FuelVolume::toLitres()`, `ProductHeight::toCentimetres()`,
  `FuelPrice::toDollarsPerLitre()` — never that value object's own
  `->format()`).
- **Formatter helpers for display, never arithmetic in Blade** — exactly
  the money.md rule, extended to every quantity: `FuelVolume::format()`
  (`"1,234.567 L"`), `FuelPrice::format()` (`"$1.459/L"`),
  `ProductHeight::format()` (`"179.32 cm"`) are each the one function
  that ever produces that string. Summing, comparing, or formatting
  several quantities in a view is a sign the computation belongs on a
  model accessor or in a service — `FuelVolumeEntryGrade::added_volume_ml`
  (a materialized rollup written by `FuelVolumeEntryService`, not a
  form-submitted column — see that table's own migration docblock) and
  `FuelVolumeCalculator`'s dispensed figure (display-only, computed on
  read, never persisted) are the two worked examples.
- **No arithmetic on a raw scaled integer either** — `$grade->tc_volume_ml->add($other)`,
  never `$grade->tc_volume_ml->thousandths() + $other`. The one
  documented exception is a calculator deliberately checking a
  derived figure's sign (`FuelVolumeCalculator` reading
  `$dispensed->thousandths() < 0` to detect a mistyped reading) — a
  quantity value object has no `isNegative()` of its own because
  nothing else in the app ever needs one, so the raw accessor is used
  directly there rather than adding a method whose only caller is a
  warning check.
