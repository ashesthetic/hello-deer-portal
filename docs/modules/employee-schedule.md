# Employee — Schedule (`modules/Employee`)

A store's weekly staff schedule — one record per `(store_id,
week_start_date)`, `week_start_date` always the Monday of the week it
represents. `#[Audited(AuditTier::Operational)]` throughout (not
Financial — a schedule becomes a money record when payroll reads it,
which isn't this module) and soft-deletable, `schedules` cascading to
`schedule_shifts`. The first standalone module built after Phase 0's
Alberta-only-time rewrite, and the worked example
`.claude/rules/datetime.md` already pointed to before it existed:
scheduled times are wall-clock intentions, stored as a local date
column plus a local time column, never a single `datetime`.

## Why `Employee`, singular

CLAUDE.md's own "Out of scope right now" section and ADR 0001 both used
to say "Employees" (plural). The module is `Employee` — one module, its
first feature (Schedule) named for what it is, not for the eventual
plural roster the module may grow to cover.

## Week identity

`Modules\Core\ValueObjects\ScheduleWeek` — a Monday-anchored calendar
week, deliberately not ISO week numbering (which disagrees with itself
at year boundaries). `ScheduleWeek::for($date)` snaps any date to its
own Monday; `::current()` is the week containing "now" in
`config('core.timezone')`; `::selectableWindow()` is the current week
plus `config('schedule.weeks_ahead')` more (default 5), the list a
week-picker offers. Always build one through this class — `Schedule`'s
own `saving()` guard throws if `week_start_date` is ever anything but a
Monday, as a defence-in-depth backstop against a hand-rolled date, not
the primary validation (that's `Modules\Employee\Rules\MondayDate` on
real user input).

## Field map

**`schedules`**

| Column | Notes |
|---|---|
| `week_start_date` | Always a Monday. `PlainDateCast`, not Laravel's built-in `'date'` cast — see that cast's own docblock: the built-in cast still serializes through the connection's full datetime format on write regardless of the format modifier, which SQLite (the test connection) stores verbatim instead of truncating the way MySQL silently does, breaking an exact-string duplicate-week lookup. |
| `status` | `Modules\Employee\Enums\ScheduleStatus`: `Draft`/`Published`. |
| `published_at`, `published_by` | Set together by `ScheduleService::publish()`, cleared together by `unpublish()`. |
| `notes` | Free text. |
| `created_by`, `updated_by`, `deleted_by`, timestamps | |

Unique on `(store_id, week_start_date)`, ignoring soft-deleted rows —
the same shadow-column technique `daily_entries`/`fuel_volume_entries`
use (`.claude/rules/soft-deletes.md`'s "Unique constraints" section).

**`schedule_shifts`** — one row per employee per shift.

| Column | Notes |
|---|---|
| `schedule_id` | `cascadeOnDelete()` at the DB level; soft-delete cascade is handled separately by `Schedule::$cascadeDeletes`, same correlation ID as the parent. |
| `user_id` | `restrictOnDelete()` — a user can't be hard-deleted out from under a shift (moot in practice, since hard deletes are banned outright, but the FK still documents the intent). |
| `shift_date` | `PlainDateCast`, same reasoning as `week_start_date` above. |
| `starts_at`, `ends_at` | Plain `TIME` columns — wall-clock intentions, not instants. |
| `notes` | Free text. |

No snapshot columns — `users` is app-owned and soft-deleted, not an
externally re-imported table, so `.claude/rules/snapshotting.md`'s
reasoning genuinely doesn't apply here. A shift whose employee is later
deactivated or soft-deleted keeps rendering that employee's real name
(`ScheduleShift::user()` chains `->withTrashed()`) rather than needing
a frozen copy of it.

## Overnight shifts

`crossesMidnight()`/`durationMinutes()`/`formatRange()` on
`ScheduleShift` are all derived from `starts_at`/`ends_at`, never
stored — a stored `is_overnight` boolean could disagree with the times
it describes after an edit that changes `ends_at` without remembering
to flip it; a derived one structurally cannot. A shift "crosses
midnight" when `ends_at <= starts_at` — equal times (a 24-hour shift)
count as crossing too. `durationMinutes()` is clock duration (adds 24h
when crossing), not elapsed real time — those two genuinely differ by
an hour on the Alberta DST fall-back/spring-forward night, which is
exactly what `ScheduleValidator::checkDstCrossing()` warns about
without blocking the save.

## Validation (`ScheduleValidator`)

Runs on every `saveShifts()` and again inside `publish()` (a week with
hard errors can never be published, even via a crafted request that
skips the edit-page UI). Hard errors block the save; warnings never do,
and both are always computed and returned together
(`ScheduleValidationResult`).

**Hard errors:**
- Unparseable start/end time.
- A shift date outside the schedule's own week.
- Longer than `config('schedule.max_shift_minutes')` (default 960 = 16h).

**Warnings** (informational only, never block a save or a publish):
- **Overlap** — the most elaborate check in the module, and originally
  a hard error; downgraded to a warning by an explicit later decision,
  since a real store legitimately schedules the same employee twice
  over the same window sometimes (covering two roles, a deliberate
  handoff) and a hard block made that impossible to save at all.
  Queried by `(user_id, shift_date range)`, deliberately **not** by
  `schedule_id`: a Sunday-overnight shift on this week must still be
  visible to next week's Monday-shift check, and an overnight shift's
  own end (which lands on the day *after* `shift_date`) must still be
  checked against same-day shifts on that following day — none of that
  detection logic changed, only what happens once an overlap is found.
  The window is `[earliest shift date − 1 day, latest shift date + 1
  day]` — safe because a shift is capped at `max_shift_minutes` (≤
  24h), so no real overlap can ever reach further than one day out.
  Every batch row is checked against every *other* row in the combined
  batch+persisted universe; touching exactly at a boundary (one ends
  when the other starts) is not an overlap.
- Daily overtime
(`config('schedule.overtime.daily_minutes')`, default 480 = 8h), weekly
overtime (`weekly_minutes`, default 2640 = 44h), a DST-crossing
overnight shift where clock hours and elapsed hours differ, a day in
the week with zero shifts, an active employee with zero shifts this
week, and less than 8 hours' rest between two of the same employee's
shifts (checked across the same broadened cross-schedule window the
overlap check uses).

## Authorization

`config('employee.abilities')` (not root `config/abilities.php` — same
per-module refinement pattern Entry/Users/FuelVolume already
established):

| Ability | Floor |
|---|---|
| `view-schedule` | Staff+ |
| `manage-schedule` | Manager+ |
| `delete-schedule` | Admin+ |

`SchedulePolicy` adds the record-level nuance a flat floor can't
express:

- A **draft** week is invisible below manager — denied outright by
  `view()`, and genuinely absent from the index query for a non-manager
  viewer (`ScheduleController::index()`), not merely 403'd on a link
  that would otherwise render.
- A week whose **end date has passed** is editable by admin+ only —
  `manage-schedule` alone isn't enough once the week is over; a manager
  is locked out, an admin isn't. Same floor governs create/edit/
  copy-from/publish/unpublish.
- `restore` is gated on `view-deleted-records` (super admin), same as
  every other module's restore action.

## The frozen-column grid

Both the interactive editor (`edit.blade.php`) and the read-only detail
view (`show.blade.php`) render the week as one table — a frozen
employee column and a sticky day-header row. See `.claude/rules/tables.md`
for the structural pattern itself (this module is its reference
implementation) and `.claude/rules/forms.md` for `x-form.time-field`/
`x-form.week-picker`, the two Core components this module actually
consumes (`x-form.employee-picker`, the third one built alongside them,
is unused since the redesign below — see its own note in forms.md).

**Every active employee is a row, always** — a Phase 5 redesign
replacing the original Phase 4 shape (rows derived from a reactive
client-side `shifts` array, employees added one at a time via a picker
before they got a row at all). There's no "add employee" step any
more: `ScheduleController::buildEditableGrid()` builds one row per
active employee (plus anyone who already has a shift on this schedule
but is no longer active — never silently dropped, badged "Inactive"
instead), and each day is a single Start/End `<x-form.time-field>`
pair — a real, individually-instantiated Blade component per cell, not
a client-side-templated raw input, because every row and cell is now
known at render time (an active employee's row exists whether or not
they have a shift yet). Leaving both fields blank means a day off; a
half-filled cell is a real validation error, not a silently-dropped
one — see `UpdateScheduleRequest`'s own docblock for exactly where
that's enforced. This also means a shift can no longer split across
two ranges on the same day through this screen — a deliberate trade
made in the redesign, not an oversight.

Each cell is keyed `"{user_id}_{shift_date}"` in the submitted form
(`shifts[{key}][starts_at]` etc.), not a bare incrementing index —
`ScheduleService::saveShifts()`/`ScheduleValidator` both iterate the
submission by value only, never by key, so the key is a free choice,
and a content-derived one lets the edit page look an old-input value
back up directly by `(employee, day)` after a validation failure
without needing a position to stay stable across the request. Per-row/
per-day/grand totals are computed once, server-side, in the same
`buildEditableGrid()` call — there's no live client-side recalculation
as you type (a deliberate simplification: the previous chip-based
editor had one, but wiring a live total across every independent
`x-time-field` instance in this shape wasn't worth the added state for
what's now a fully page-reload-driven save flow).

The read-only show page is unaffected by any of this — it still loops
a grouped-by-employee, grouped-by-date shape computed once in
`ScheduleController::buildReadOnlyGrid()`, with its own totals column
and row (the redesigned editor dropped the separate totals column,
folding each row's total into the employee name cell instead — the
show page's shape wasn't asked to change, so it didn't).

## Index, show, delete

- **Index** — newest week first, an optional `?status=` filter, a
  "this week" card pinned above the paginated table (always visible
  regardless of which page/filter the table itself is on — either
  links straight to the current week's schedule or offers to create
  one), and the standard super-admin `?with_deleted=1` toggle
  (`.claude/rules/soft-deletes.md`).
- **Show** — the read-only grid above, plus `<x-audit-history
  :with-correlated="true">` (shift-level changes share the parent
  schedule's save correlation ID, so they surface in the same
  timeline without the view needing to enumerate shift rows itself).
- **Delete** — a reason-required confirmation modal (same shape as
  every other module's delete flow, even though Schedule is
  Operational tier and wouldn't strictly require one) — soft-deletes
  the schedule and cascades to every shift under one correlation ID,
  restorable together, never separately, by a super admin.

## Copying a week

`ScheduleService::copyFromWeek()` copies every shift from a prior week
onto the target week, keeping each shift's weekday (a Monday shift
copies to the target week's Monday) and skipping any employee who is
no longer active — reported back as a skipped count, never a silent
drop. Offered from the editor as a collapsed "Copy from another week"
panel, listing up to 10 prior weeks with their shift counts.

## Testing

`modules/Employee/tests/` — `ScheduleWeekTest`/`ScheduleShiftTest`/
`ScheduleTest` (value object and model behaviour, including the
Monday-only guard and overnight duration math), `ScheduleValidatorTest`
(every hard-error and warning case above, including the cross-schedule
overlap and short-rest-gap windows), `ScheduleServiceTest` (save/
publish/unpublish/copy/clear, all inside their own transactions),
`ScheduleAuthorizationTest` (the floor + policy table above, per role),
`ScheduleEditorGridTest` (the redesigned grid's own HTTP-level
behaviour: every active employee gets a row including one with zero
shifts, an inactive employee with an existing shift still gets one, a
blank cell is a day off, a half-filled cell is a real error, and saving
an existing cell updates rather than duplicates it), and
`ActiveEmployeeReaderTest` in `modules/Users/tests` (the contract this
module consumes — see `.claude/rules/modules.md`'s note on it being the
first genuinely cross-module-consumed contract in this codebase).
Frozen-column/sticky-header rendering itself isn't Pest-testable — see
`.claude/rules/tables.md`'s own testing note.
