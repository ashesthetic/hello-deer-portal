# Derived-record conventions

A **derived record** is one this app computes from other data it also
owns — a `WorkHour` row pushed from a published `Schedule`, a `Paystub`
generated from `WorkHour` rows and an hourly wage — rather than typed
in directly as the primary source of truth. Two failure modes are
specific to this shape, and neither shows up in an ordinary CRUD
record: **silently overwriting a hand correction** when the source
data changes and the derived record is regenerated, and **an
untraceable do-over** when a derived record needs fixing after the
fact. This file is the pattern this codebase uses against both,
factored out from its two worked examples —
`Modules\WorkHours\Services\WorkHoursPushService` and
`Modules\Paystubs\Services\PaystubGenerationService` — rather than
re-derived per module.

## Rule 1: a hand correction is a protected state, tracked separately from provenance

A derived record needs to answer two independent questions, and they
must never collapse into one flag:

1. **Where did this come from?** (`WorkHour.source` —
   `WorkHourSource::Schedule`/`Manual`; provenance only, purely
   informational.)
2. **Has a human corrected it since?** (`WorkHour.adjusted_at`/
   `adjusted_by`; the thing that actually changes regeneration
   behaviour.)

Keeping these separate is deliberate — a schedule-pushed row can be
hand-corrected without losing the fact that it originated from a push
(`Modules\WorkHours\Enums\WorkHourSource`'s own docblock). Collapsing
them into one "is this locked" flag would lose that distinction the
moment someone needed it.

## Rule 2: regenerating never silently overwrites a hand correction

`WorkHoursPushService::buildPlan()` classifies every `(user_id, date)`
pair it's asked to push into an outcome — `Create`/`Update`/
`Unchanged`/`SkippedAdjusted`/`SkippedNoShifts`/`SkippedFuture` — and a
row flagged `isAdjusted()` becomes `SkippedAdjusted`: **the push does
not touch it**, by default. Overwriting it anyway requires an explicit,
separate opt-in (`override_adjusted`), gated on its own ability
(`override-work-hours`, checked server-side even though the UI only
ever shows the toggle to someone who already has it — a crafted
request from anyone else silently downgrades to `false` rather than
honouring the flag). An override that does happen writes a
system-generated reason onto the resulting audit row (via
`Modules\Core\Support\DeletionReasonContext::withReason()` — reused
here despite its name, since its `write()` call already threads a
reason through *any* event type, not just deletes) and clears
`adjusted_at`/`adjusted_by`, since the row is push-authoritative again.

**The preview and the actual write share one code path.** Both
`WorkHoursPushService::preview()` and `::apply()` call the same
`buildPlan()` — the confirmation screen a user sees is never a
separate approximation of what `apply()` is about to do, it's a direct
call to the exact function that decides it. This is what makes "never
silently" actually true: there is no way for the plan shown and the
plan executed to diverge, because they're the same computation.

## Rule 3: when the derived record is itself a financial record, correcting it means void-and-reissue, not an in-place edit

`Modules\Paystubs\Models\Paystub` takes a different shape than
`WorkHour` for the same underlying problem, because a saved paystub is
a financial record in its own right, not a mutable cache of hours: it
is **never edited in place**, full stop. There is no in-place
"adjusted" flag on `Paystub` at all — correcting one means voiding it
(`->deleteWithReason($reason)`, required by the Financial-tier
deletion-reason guard) and generating a replacement.

The "never silently" guarantee still holds, just structured
differently than WorkHours' skip-and-flag approach:

- `PaystubGenerationService` detects a voided sibling for the same
  `(user_id, pay_date, tax_year)` automatically and links the
  replacement's `reissue_of_paystub_id` back to it the moment it's
  generated — a regenerate-after-void is traceable by construction,
  not by remembering to link it.
- The preview page shows this plainly *before* confirmation ("Reissue
  of #X"), the same "preview and apply share one computation"
  guarantee Rule 2 describes — `confirm()` calls `preview()` itself
  and persists exactly what it returns.
- The detail page cross-links both directions (the voided original
  links forward to its replacement, the replacement links back) so
  neither record is an orphaned dead end in the audit trail.
- A plain uniqueness constraint would make void-then-reissue
  impossible outright (a soft-deleted row still occupies its key under
  ordinary SQL semantics) — `paystubs_employee_period_unique`'s
  active-only shadow-column index (the same technique
  `work_hours`/`schedules` use for their own uniqueness) is what makes
  the freed slot actually reusable. See `.claude/rules/soft-deletes.md`'s
  "Unique constraints" section for the mechanism itself.

## Which shape to use for a new derived record

- **A record whose current value matters more than its history, and
  where "still correct after the source changed" is the common case**
  (a cache of scheduled hours, e.g.) — WorkHours' shape: provenance +
  a separate adjusted flag, regeneration skips-and-flags rather than
  overwrites, an explicit override opts back in.
- **A record that's itself a legal/financial artifact once saved —
  something a report, a T4, or an employee's own copy might already
  reference** — Paystubs' shape: no in-place mutation at all, void
  with a reason, reissue as a new linked row.

Both share the same non-negotiable core: a derived record never
regenerates over a human's own correction without that being an
explicit, visible, auditable action — never a side effect of running
the same generation step twice.
