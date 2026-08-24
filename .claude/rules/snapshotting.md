---
paths: "modules/**/*.php"
---

# Snapshotting conventions

When a financial record references a row from a table this app doesn't
own — a manually re-imported external table (`pb_departments`, see
`docs/external-tables.md`), or even this app's own table when the
record needs to survive that row changing shape *later* — snapshot the
display fields and the derived grouping at write time, rather than
looking them up live every time the record is read.

## Why

A financial record is a record of what happened on a specific day. If
the thing it references is renamed, renumbered, or reclassified after
the fact, last quarter's numbers must not silently change underneath a
report someone already relied on. A live lookup is correct for
populating a *form* (show the current name, the current grouping, so a
user editing today's entry sees today's reality); a frozen snapshot is
correct for *history*.

## The pattern

1. **Snapshot the display fields**, not just the foreign key — a name,
   a code, whatever a report would otherwise need a live join to show.
   Write them once, at save time, from a live lookup through the
   owning module's published contract (never the model directly — see
   `docs/adr/0001-module-boundaries.md`). Never refresh them on a later
   read.
2. **Snapshot the derived grouping too**, if one exists — which
   category a thing belonged to, which section, which tier. A grouping
   computed from a snapshot on read (never from live membership) stays
   frozen the same way the display fields do.
3. **Materialise an aggregate rollup**, if the record needs one (a
   category total rolled up into a section total, e.g.), by rewriting
   it from the snapshot data inside the same transaction as the parent
   save — not computing it on read. This keeps a report a single query
   and guarantees the rollup can never drift from what was actually
   snapshotted.
4. **Render a dangling reference gracefully.** The row a snapshot
   pointed at can be renamed, renumbered, or removed entirely by the
   next external re-import — that's expected and routine, not
   exceptional. Fall back to the frozen snapshot name; if even that's
   blank, a clearly-labeled placeholder ("Unknown category (#42)"),
   never a blank cell or a thrown error.
5. **No foreign key on a snapshot column that points outside this
   app's control**, for the same reason a snapshot column exists in the
   first place: a constraint would either block the next external
   import or cascade-delete data this app owns, and a snapshot value is
   deliberately allowed to point at something that no longer exists
   live. See `docs/external-tables.md`'s own reasoning for
   `section_department.department_id`, which predates this rule and
   established the same no-FK convention for the live-reference case
   this rule extends to the snapshot case.

## Worked example

`Modules\Entry`'s Daily Data module is the reference implementation —
see `docs/modules/daily-data.md`.

- `daily_entry_category_sales` snapshots `department_name_snapshot`,
  `department_number_snapshot`, `section_id_snapshot`, and
  `section_name_snapshot` from a live `DepartmentRepositoryContract`
  lookup and the `section_department` pivot, at save time, in
  `Modules\Entry\Services\DailyEntryService::upsertCategorySales()`.
  None of the four columns has a foreign key.
- `daily_entry_section_totals` is the materialised rollup, fully
  deleted and rewritten from those snapshot columns (never from live
  `section_department` membership) inside the same `DB::transaction()`
  as the parent save — see `DailyEntryService::rewriteSectionTotals()`.
- `Modules\Entry\Models\DailyEntryCategorySale::categoryLabel()` is the
  dangling-reference fallback: the live department's name if a lookup
  still finds one, otherwise the frozen snapshot name, otherwise
  `"Unknown category (#{id})"` — never blank, never an exception.
- The show page (`modules/Entry/resources/views/daily-data/show.blade.php`)
  groups category sales by each row's own `section_id_snapshot`, never
  by querying `section_department` — a department moved to a different
  section next month does not change how last month's entry renders.
