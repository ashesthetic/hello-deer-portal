# 0004. Audit Tiers, Correlation IDs, and a Global Listener

## Status

Accepted

## Context

ADR 0003 established a custom `audits` table over `spatie/laravel-
activitylog`, written by `Modules\Core\Concerns\Auditable` — a trait a
model had to remember to `use`. In practice, only one model in the app
(`Modules\Demo\Models\DemoItem`) ever used it; `Store`, `Setting`, and
`TaxRate` shipped un-audited, and `User`'s role changes were logged by a
one-off manual `Audit::record()` call rather than the trait, specifically
to avoid also auditing password rehashes. That's the exact failure mode
an audit trail can't afford: coverage that depends on someone
remembering to opt a model in, discovered — if it's discovered at all —
during a dispute, long after the gap opened.

A second problem: every audit row looked the same regardless of what it
recorded. A tax-rate correction and an invoice payment landed in the same
table with the same weight, with no way to say "purge the low-stakes
noise after a year" without also risking purging something that
mattered, and no way to say "this one has to survive even a failed
transaction."

A third gap: a single user action that touches many rows (a Daily Data
entry's header plus its line items) had no way to render as one event in
a history view — each row's audit entry stood alone, with nothing tying
them together as one submission.

## Decision

**A global wildcard Eloquent listener** (`Event::listen('eloquent.*',
Modules\Core\Listeners\AuditEloquentEvents::class)`, registered in
`CoreServiceProvider`) replaces the opt-in trait. It sees every model's
`created`/`updated`/`deleted`/`restored`/`forceDeleted` event, present
and future, with nothing to remember per model. `Modules\Core\Concerns\
Auditable` is deleted outright, not left in place as a dead option —
leaving it around risked a model using it *and* being caught by the
listener, producing duplicate rows.

**Three tiers**, declared with a PHP attribute
(`#[Audited(AuditTier::Financial)]`, visible right on the class, unlike a
config array) — `Financial` (same-transaction write, never purged,
eligible for settlement snapshots), `Operational` (retained, the default
for a model with no attribute at all), `Reference` (event + actor only,
no field diffs, purged after 12 months). An unclassified model is still
audited — never silently skipped — but `php artisan audit:coverage
--check` (wired into `composer check`) fails the build until every model
has an explicit tier or a reasoned `#[NotAudited]`. This is what makes
coverage a build-time guarantee instead of a code-review discipline.

**Correlation IDs** — one UUID per request/console invocation/queued job,
stamped before any model change happens (middleware for web/api, event
listeners for console/queue) and carried on every audit row written
during it. Rows are grouped by this in the history UI, so fourteen
line-item changes from one form submission render as one timeline event.
This is the one piece of this design that genuinely can't be retrofitted
— a row written without a correlation ID can never be grouped
afterward — which is why it's built now rather than left for later.

**Settlement snapshots** (`Audit::snapshot($model)`) — a full immutable
attribute snapshot at lock/settlement time, alongside the ordinary diff
trail, for the small set of records where diff-replay correctness
matters enough to want a second, independent copy. Mechanism only; no
model uses it yet.

The `audits` table itself is extended in place (renamed/added columns —
`correlation_id`, `subject_label`, `tier`, `source`, `user_name`,
`user_role`), not replaced with a second table — ADR 0003's reasoning for
a custom, app-owned schema over a general-purpose package still holds,
and now applies more strongly given tiers/correlation/snapshots are
schema needs no general-purpose activity-log package models natively.

## Consequences

- No model needs a trait to be audited. The only per-model action —
  declaring a tier — is enforced by the build, not by convention alone.
- `User` is now audited like any other model (`#[Audited(AuditTier::
  Operational)]`); the redaction config (`*password*`, `*token*`, …)
  handles the password-rehash-noise concern the old manual-audit-call
  design was working around, rather than avoiding auditing the model.
- Bulk `->update()`/`->delete()` on a query, `->saveQuietly()`, and
  `->withoutEvents()` all still bypass Eloquent events — nothing about
  this design changes that; `scripts/check-conventions.sh` bans all
  three so the gap is caught at review time, not left as a silent hole.
- See `.claude/rules/auditing.md` for the day-to-day mechanics.
