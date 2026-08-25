# Daily Data (`modules/Entry`)

A store's daily till/shift reconciliation — one record per
`(store_id, business_date)`. Lives under `modules/Entry` alongside
Sections, not a separate `modules/DailyData` — see this document's
"History" section for why. Admin and above only, end to end (view,
create/edit, delete); no manager or staff access, no lock-after-N-days
rule. `#[Audited(AuditTier::Financial)]` and soft-deletable throughout.
One exception to the Admin floor: the Voids & Key Overrides fields (see
the field map below) are super_admin only — not even an admin sees or
can submit them.

## Field map

`daily_entries` is the parent record. Every `*_cents` column is
`Modules\Core\Casts\MoneyCast` (see `.claude/rules/money.md`); every
money value below is typed in from the printed report **exactly as
shown**, even when it disagrees with its own components — see
"Reconciliation, not validation" below.

| Group | Column | Notes |
|---|---|---|
| Identity | `business_date` | The business day this entry is *for* — a plain calendar-day label the picker sets directly, not derived from an instant. See `Modules\Core\Concerns\HasBusinessDate`. |
| | `status` | `draft` \| `complete` (`Modules\Entry\Enums\DailyEntryStatus`). Only `complete` entries feed reports. Draft skips completeness validation on save — types and the `(store_id, business_date)` uniqueness constraint still apply either way. |
| Sale | `total_sales_cents`, `fuel_sales_cents`, `item_sales_cents`, `store_discount_cents` (signed), `penny_rounding_cents` (signed), `safedrop_count`, `safedrop_total_cents`, `cash_on_hand_cents` | |
| **child table** | `daily_entry_fuel_sales` | One row per fuel grade — see below. `fuel_sales_cents` above is still the typed-in report total; the reconciler's "Fuel Grade Sales vs Fuel Sales" check is what cross-checks the two, same as every other typed-vs-summed pair in this table. |
| GST | `fuel_gst_cents`, `item_gst_cents` | |
| **computed** | `total_gst_cents` | **Not a column.** Accessor: `fuel_gst_cents + item_gst_cents`. Rejected outright (`'prohibited'`) if a form submits it. |
| Sale breakdown | `pos_sale_cents`, `cash_sale_cents`, `loyalty_cents`, `coupon_cents`, `payouts_cents` | |
| Payout breakdown | `pos_payout_cents`, `lotto_payout_cents`, `cashback_payout_cents`, `uhaul_payout_cents`, `vendor_payout_cents` | |
| Transaction summary | `total_transactions`, `fuel_transactions`, `store_transactions` | Plain counts, not money. |
| **Voids & Key Overrides — super_admin only** | `void_transaction_count`, `undo_key_hits`, `clear_key_hits` | Plain counts, not money. Gated on `view-daily-data-sensitive`/`manage-daily-data-sensitive` (`Role::SuperAdmin`) — one tier above every other Daily Data field, which stops at `Role::Admin`. Hidden entirely from the create/edit form and the show page for anyone below super_admin (never rendered disabled), and rejected outright by `StoreDailyEntryRequest`/`UpdateDailyEntryRequest` (`Rule::prohibitedIf`) if a lower-role actor's request somehow includes them anyway. Always `nullable`, unlike most of this table — a super admin filling in the rest of an entry doesn't necessarily have this data every time. Omitted-from-the-request (the normal case for an admin's own save) leaves the existing value untouched rather than zeroing it — see `DailyEntryController::ATTRIBUTE_FIELDS`'s own comment. |
| Loyalty | `journey_discount_cents`, `aeroplan_discount_cents` | |
| **computed** | `loyalty_total_cents` | **Not a column.** Accessor: `journey_discount_cents + aeroplan_discount_cents`. Also `'prohibited'` on submit. |
| **computed, written by the reconciler** | `variance_cents` | The one column the reconciler itself writes, not a form field — the aggregate absolute variance across all 9 checks (see below), written back in the same transaction as every save so an "entries that don't balance" report never needs to recompute every check. |
| Bookkeeping | `created_by`, `updated_by`, `deleted_by`, timestamps | |

Four child tables, each a cascade child of `daily_entries`
(`DailyEntry::$cascadeDeletes`), each carrying its own `store_id` +
`BelongsToStore` alongside the parent's (redundant but intentional —
see `Modules\Demo\Models\DemoExpenseLineItem`, the established
precedent for a Financial-tier cascade child doing the same):

- **`daily_entry_shifts`** — one row per shift number, arbitrary count.
  "Shifts" on the parent is a *derived*, read-only count of these rows
  — never a separately typed number.
- **`daily_entry_card_transactions`** — one row per terminal (`pos`,
  `afd` — `Modules\Entry\Enums\Terminal`), never twenty columns on the
  parent. Both rows always exist, zeroed if unused. Card brand columns
  are named off `Modules\Entry\Enums\CardBrand::column()`, the one
  source both terminal panels (and any future report) iterate so they
  can't drift apart. `up_credit_cents` is UnionPay Credit.
- **`daily_entry_fuel_sales`** — one row per fuel grade (`regular`,
  `midgrade`, `premium`, `diesel` — `Modules\Entry\Enums\FuelGrade`), the
  same "one row per fixed enum case, always all present" shape as card
  transactions above, not four quantity/sale/avg-price column triplets
  on the parent. Each row carries `volume_thousandths` (litres × 1000,
  `Modules\Core\Casts\FuelVolumeCast`) and `sale_cents`, both typed in
  directly from the report. Average price per litre
  (`DailyEntryFuelSale::avg_price`) is **not** a column — an accessor
  derived as `sale_cents ÷ volume_thousandths`
  (`Modules\Core\ValueObjects\FuelPrice`), `null` when volume is zero
  rather than a division-by-zero error. `x-form.fuel-volume` is the form
  field for quantity (litres, 2 decimals, never negative — deliberately
  not `FuelVolume`'s own 3-decimal/thousandths pump-meter precision,
  since this is a hand-typed daily total, not a raw pump reading; see
  `.claude/rules/forms.md`); average price is a read-only live-computed
  display, never a form field, the same treatment Total GST/Loyalty
  Total already get.
- **`daily_entry_category_sales`** — one row per `pb_departments`
  category assigned sales that day, with `department_name_snapshot`,
  `department_number_snapshot`, `section_id_snapshot`, and
  `section_name_snapshot` frozen at save time. See
  `.claude/rules/snapshotting.md` — this table is that rule's worked
  example. Also carries `item_count` — the number of items sold under
  that category that day, typed in alongside `sales_cents`/`gst_cents`.
  A plain unsigned count, not money; it has no reconciliation check of
  its own (there's no report-level "items sold" total on `daily_entries`
  to cross-check it against, unlike `sales_cents`/`gst_cents` against
  `item_sales_cents`/`item_gst_cents`), and it isn't rolled up onto
  `daily_entry_section_totals` below.
- **`daily_entry_section_totals`** — the materialised rollup of
  category sales grouped by their *snapshot* section, fully rewritten
  (not diffed) inside the same transaction as the parent save. A
  category with no section contributes to a synthetic "Unassigned"
  bucket that's displayed everywhere but never persisted as a row here.

## Reconciliation, not validation

`Modules\Entry\Services\DailyEntryReconciler` runs 9 checks comparing a
value that's typed in directly against the sum of its own components —
`total_sales_cents` vs. `fuel_sales_cents + item_sales_cents`, e.g. Each
check reports an expected value, an actual value, a variance, and a
severity (`Informational` if the variance is within
`config('entry.daily_data.tolerance_cents')` — 0 by default — otherwise
`Warning`).

**None of these checks can ever block a save**, and this is deliberate,
not an oversight: a daily entry is a transcription of a printed report,
and the report itself frequently doesn't balance perfectly — a few
cents of till rounding, a genuine till shortage, a shift that ran
early. Rejecting the save because the numbers disagree would make the
disagreement impossible to record in the first place, which defeats the
entire point of a reconciliation feature — the discrepancy is the thing
someone needs to see and investigate, not a data-entry error to be
blocked at the door. The reconciliation panel renders every warning in
amber, never red, and never disables the submit button — see Phase 3's
own brief.

The 9 checks: fuel + item sales vs. total sales; fuel grade sales (the
sum of all four `daily_entry_fuel_sales` rows' `sale_cents`) vs.
`fuel_sales_cents`; the sale breakdown vs. total sales; the payout
breakdown vs. payouts; category sales vs. item sales; category GST vs.
item GST; fuel + store transactions vs. total transactions (the one
count-based, not money-based, check — a transaction count disagreeing at
all is always a `Warning`, with no tolerance applied); card totals (both
terminals, all 7 brands) vs. POS sale; and the loyalty breakdown vs. the
loyalty total accessor (this last one balances by construction, since
both sides derive from the same two inputs — it exists to surface the
total, not to catch a real discrepancy).

`modules/Entry/resources/js/daily-entry-form.js` mirrors these same 8
formulas in JavaScript for a live client-side preview as the user
types — the same kind of intentional, accepted PHP/JS duplication
`resources/js/datetime.js` already carries for `Modules\Core\Support\AppDate`.
The server-side recalculation on save is authoritative regardless; the
JS version is a preview only.

## Category Sales and Section Sales: live vs. snapshot

The **create/edit form** groups categories by their **live** current
section (`DailyEntryController::categorySections()`, via
`DepartmentRepositoryContract` and the `section_department` pivot) —
the same live lookup `DailyEntryService::save()` itself re-resolves on
every save, edit included, so the form and the write path always agree
on what's about to be snapshotted.

The **show page** groups categories by each row's own **frozen**
`section_id_snapshot`/`section_name_snapshot`
(`DailyEntryController::snapshotCategorySections()`) — never live
membership. Moving a department to a different section next month does
not change how last month's entry renders; renaming a department in
the next `pb_departments` re-import does not change an existing entry's
rendered category name. See `.claude/rules/snapshotting.md`.

## History

This module's spec originally called for a new `modules/DailyData`
directory. Phase 0's introspection found that `modules/Entry` already
registered the `entry.daily-data` route, a placeholder controller, and
three reserved abilities specifically for this build — so it was built
there instead, replacing the placeholder rather than duplicating the
pattern in a sibling module.
