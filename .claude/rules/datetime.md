---
paths: "modules/**/*.php"
---

# Datetime conventions

- Storage and display are both `config('core.timezone')` (America/Edmonton)
  — see CLAUDE.md non-negotiable #6. This app serves one store in one
  province: there is no UTC storage layer and no second timezone
  anywhere in the stack. Everything display/parse/range/business-day
  related funnels through `Modules\Core\Support\AppDate`: the Carbon
  macros it registers (`$record->created_at->dateMedium()`),
  `<x-datetime>`, the `$dt` Alpine magic, and the `AlbertaDate`/
  `AlbertaTime` validation rules all delegate to it. Banned outside
  `AppDate.php` itself: `whereDate()`, `Carbon::today()`/
  `CarbonImmutable::today()`, a bare/global `today()` call, a raw
  `date(...)` call, and an ad-hoc `->format()` on a Carbon instance.
  `composer check` runs `scripts/check-dates.sh` to catch these
  mechanically — a genuine false positive (not a date at all, e.g. a
  future `$money->format()` call) gets a trailing
  `// check-dates-ignore` comment, not a broader exclusion.
- Never build a day/business-day query range by hand — that's exactly
  what produces a silent off-by-one-day or off-by-a-shift bug:

  ```php
  // Wrong — Carbon::today() is banned outside AppDate.php for exactly
  // this reason, and hand-rolling the range invites an off-by-one at
  // a DST boundary:
  Sale::whereDate('created_at', Carbon::today())->get();

  // Right — AppDate's range helpers already do the DST-aware span math
  // (23h/25h on a transition day, not always exactly 24h):
  [$start, $end] = AppDate::rangeForBusinessDay();
  Sale::whereBetween('created_at', [$start, $end])->get();
  ```

  `AppDate::now()`/`AppDate::today()` are for local wall-clock
  *comparisons and business logic* — never as a query-bound value. Use
  `rangeForLocalDay()`/`rangeForBusinessDay()` for that; both return a
  half-open `[start, endExclusive]` pair for `whereBetween`.
- A `string` input to any `AppDate` method (`format()`, `dateMedium()`,
  `startOfLocalDay()`, `businessDateFor()`, `parse()`, …) is always
  interpreted in `config('core.timezone')` — there is only ever the one
  zone, so there is no "which direction does this string go" question
  to get wrong. `parse()` is still the one method meant for lenient,
  multi-format user-input text (`'13 Aug 2026, 3:45pm'`, `'13/08/2026'`,
  …); every other method expects an already-normalized DB-column-shaped
  string (`'Y-m-d H:i:s'`/`'Y-m-d'`) or a `DateTimeInterface`.
- **Scheduled times are wall-clock intentions, not instants.** A shift,
  a planned event — anything that names a future local date and time
  someone intends to act on — is stored as a local date column plus a
  local time column, never a single `datetime`/`timestamp` column. The
  distinction matters because a `datetime` column names an instant (10am
  *right now*, whenever "now" turns out to be), while a schedule names a
  wall-clock intention (10am, whatever the clock says) — storing the two
  the same way is what makes a scheduling feature silently wrong across
  a DST transition. This module (Employee/Schedule) is the worked
  example once it's built.
- **A pure date-range-identity value object needs no `AppDate`
  dependency at all, when it never computes relative to "now".**
  `Modules\Core\ValueObjects\ScheduleWeek` still depends on `AppDate`
  (its `current()` factory resolves "the week containing right now"),
  but `Modules\Paystubs\ValueObjects\PayPeriod` — a pay date's period
  boundaries, always a deterministic function of an already-known input
  date — has nothing "now"-relative in it anywhere, so it takes the
  same "deliberately dumb" posture `Modules\Core\ValueObjects\DateRange`
  already does: plain `CarbonImmutable` arithmetic, no `AppDate` call,
  no config lookup. Its own test suite is the reference example for
  proving "dates as dates, not timestamps" specifically: a pay date
  passed with a time component (`'2026-02-22 23:59:59'`) must resolve
  to the identical period a bare `'2026-02-22'` does — a value object
  whose only failure mode would be treating its input as an instant
  instead of a calendar day.
- **A shift/event history table sorts by primary key, not by
  timestamp.** Alberta observes DST — on the November fall-back night
  the local clock reads 1:00am–1:59am twice, so two rows written an
  hour apart can carry the identical local timestamp. This isn't data
  loss and doesn't justify a UTC layer, but a `created_at` sort can
  silently reorder same-timestamp rows on that one night a year. `id`
  (or any other monotonic insert-order column) doesn't have that
  problem. `Modules\Core\Http\Controllers\AuditLogController` and
  `AuditHistoryController` both already order by `id` — copy that, not
  a timestamp column, for any new history/timeline view.

## Format catalogue

Every key below is a real `AppDate` method (`AppDate::dateMedium($x)`),
a config-map entry (`AppDate::format($x, 'dateMedium')`), a Carbon
macro (`$x->dateMedium()`), and a JS function of the same name in
`resources/js/datetime.js`. Example output is for `2026-08-13 15:45:30`
Alberta local time (a Thursday).

| key | output |
|---|---|
| `time` | `3:45pm` |
| `timeWithSeconds` | `3:45:30pm` |
| `time24` | `15:45` |
| `dateFull` | `Thursday, 13 August 2026` |
| `dateLong` | `13 August 2026` |
| `dateMedium` | `13 Aug 2026` |
| `dateShort` | `13/08/2026` |
| `iso` | `2026-08-13` |
| `dayMonth` | `13 Aug` |
| `dayMonthLong` | `13 August` |
| `monthYear` | `August 2026` |
| `monthYearShort` | `Aug 2026` |
| `weekday` | `Thursday` |
| `weekdayShort` | `Thu` |
| `dateTimeFull` | `Thursday, 13 August 2026 at 3:45pm` |
| `dateTimeLong` | `13 August 2026 at 3:45pm` |
| `dateTimeMedium` | `13 Aug 2026, 3:45pm` |
| `dateTimeShort` | `13/08/2026 3:45pm` |
| `isoDateTime` | `2026-08-13 15:45` |

Plus composite methods: `relative()`, `smart()`, `dateRange()` (en
dash `–`, U+2013 — not a hyphen, and not the em dash `—`, U+2014 used
for `null_placeholder`), `timeRange()`, `duration()`. All display
methods accept `null` and return `config('core.null_placeholder')`
(default `—`) instead of throwing.

## `<x-datetime>`

```blade
<x-datetime :value="$sale->created_at" />
<x-datetime :value="$sale->created_at" format="dateShort" title-format="isoDateTime" />
```

Defaults to `format="dateTimeMedium"`, `title-format="dateTimeFull"`
(the `title` attribute carries the full-precision string for hover).
`@localTime(...)` still works as a thin legacy alias over
`AppDate::dateTimeMedium()`, but `<x-datetime>` is the documented path
for new views.

## `business_date`

A shift/financial table (records keyed to a business day, not a
calendar day — see `Modules\Core\ValueObjects\BusinessDay`'s own
docblock) gets a `business_date` DATE column: pair
`Modules\Core\Concerns\HasBusinessDate` (auto-populates it on create,
from `BusinessDayResolver::today()` — never the row's insert
timestamp directly, never clobbering an explicitly pre-set value) with
`Modules\Core\Casts\BusinessDateCast` on the model's own `casts()`
array — the trait doesn't imply the cast, the same way `BelongsToStore`
doesn't imply `MoneyCast`. See `.claude/rules/migrations.md` for the
column convention. Because the global audit listener records raw
pre-cast attribute values (see `.claude/rules/auditing.md` and
`docs/adr/0003-money-and-audit-trail.md`), a `business_date` column is
audited as its true `Y-m-d` string, the same guarantee `MoneyCast`
already gets for cents.

## Validation

`AlbertaDate`/`AlbertaTime` (`Modules\Core\Rules\`) validate a field
against the formats above (`AlbertaDate` via `AppDate::parse()`,
`AlbertaTime` — time-only, not covered by `parse()` — against
`time`/`timeWithSeconds`/`time24` directly):

```php
$request->validate([
    'starts_on' => ['required', new AlbertaDate],
    'shift_start' => ['required', new AlbertaTime],
]);
```

Both only validate — a controller/form request calls `AppDate::parse()`
itself on the already-validated value to get the `CarbonImmutable` to
store.

## JS parity

`resources/js/datetime.js` mirrors every format key and `smart()`/
`relative()`/`dateRange()`/`timeRange()` exactly — hardcoded English
month/weekday arrays, never `Intl`'s locale-formatted text, so output
matches PHP byte-for-byte. Exposed as the `$dt` Alpine magic:
`<span x-text="$dt.dateMedium(value)"></span>`. A bare string is parsed
as plain browser-local time (no zone suffix appended) and read back
with plain `Date` getters — correct because this app is used on-site in
Alberta, so browser-local and Alberta are the same clock, same as the
PHP side's single-zone assumption. Known, accepted drift risk: the
null-placeholder constant in that file is hardcoded independently of
`config('core.null_placeholder')` — there's no config-to-JS bridge in
this app, so keep both in sync by hand if it changes.

## Testing

Business-day/DST logic gets real edge-case coverage, not just the
happy path — see `modules/Core/tests/Unit/AppDateDstTest.php` for the
pattern (spring-forward → a 23-hour `rangeForLocalDay`; fall-back →
25 hours, no record double-counted or dropped at the boundary; a
transaction just before a business-day cutover resolving to the
*previous* business day) and copy it rather than re-deriving DST
handling from scratch in a future module's tests.
