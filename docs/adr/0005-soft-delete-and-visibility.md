# 0005. Universal Soft Deletes, Deleted-By, and the Visibility Flag

## Status

Accepted

## Context

`SoftDeletes` + `BelongsToStore` were already the documented pair every
business-data model was supposed to use together (CLAUDE.md non-negotiable
#4), but nothing enforced it — the same shape of gap ADR 0004 closed for
auditing. In practice, only `Modules\Demo\Models\DemoItem` actually had
`SoftDeletes`; `App\Models\User`, `Modules\Core\Models\Store`, `TaxRate`,
and `Setting` did not, meaning a plain `->delete()` on any of them was a
genuine, permanent hard delete. "Who deleted this" was also unanswerable —
`deleted_at` says when, never who.

There was also no story for letting a `super_admin` actually look at
deleted data without either exposing it to every user or building a
separate audit-only view — and no story for the two bugs soft deletes
always cause: a trashed row's unique value blocking reuse, and a display
relation going blank when the thing it points to is trashed.

## Decision

**A wrapper trait, not the bare Illuminate one.**
`Modules\Core\Concerns\SoftDeletes` composes
`Illuminate\Database\Eloquent\SoftDeletes` but fully reimplements
`runSoftDelete()`/`restore()` to add `deleted_by` (from the same actor-
resolution chain the audit system already uses), because Illuminate's own
`runSoftDelete()` issues its own raw query-builder `update()` touching only
`deleted_at`/`updated_at` — setting `$model->deleted_by` in a `deleting`
listener would silently never persist otherwise. Same trait name as
Illuminate's, so existing `use SoftDeletes;` call sites barely change.

**The same build-enforcement shape as auditing.** `softdelete:coverage
--check` (wired into `composer check`) fails the build on any model
missing the trait, unless it carries a reasoned `#[NotSoftDeleted(...)]` —
legitimate for pivot/framework-internal models only. `Modules\Core\Models\
Audit` is the one example, itself already append-only.

**All four pre-existing non-Audit models were retrofitted in this same
change** (`User`, `Store`, `TaxRate`, `Setting`) rather than carrying a
"known gap" list — the rule is "nothing is ever deleted," and that has to
hold for data already in the system, not only for models written after
this ADR. `User`'s retrofit is the one with real teeth: its plain-unique
`email` column needed the same active-only fix as any other retrofit
(`Blueprint::uniqueActive()`, see below), and its existing
last-super-admin `deleting` guard now also fires on an ordinary soft
delete — with no logic change needed, since `UserRoleService::
isLastSuperAdmin()`'s count already excludes trashed rows via the standard
`SoftDeletingScope`.

**Cascades reuse the existing correlation ID**, not a new mechanism.
`$cascadeDeletes` names relations to sweep along with a parent's
delete/restore (`Modules\Core\Support\SoftDeleteCascade`, hooked from
`deleting`/`restoring`). Restoring a parent restores only children whose
own `deleted` audit row shares that specific delete operation's
correlation ID — recovered by looking up the parent's own most recent
`deleted` audit row — never every trashed child. Each direction is a
single, self-contained `DB::transaction()`, deliberately not mirroring
`AuditEloquentEvents`'s own begin-at-`deleting`/commit-at-`saved` split
across two independently-registered listeners: that split relies on
wildcard-vs-exact-name listener dispatch ordering that isn't safe to
compound with a second, independent begin/commit pair. When the parent is
Financial-tier, the audit listener's own existing transaction already
wraps the whole cascade for free.

**Financial-tier deletes require a reason.** `deleteWithReason($reason)`
is the one sanctioned entry point; a bare `->delete()` on a Financial-tier
model throws `MissingDeletionReasonException` from
`AuditEloquentEvents`'s `deleting` handler. The reason lands on a new
`reason` column on `audits` (not folded into `changes`, so it stays
queryable and the fixed diff shape Reference-tier rows depend on staying
null is undisturbed).

**The visibility flag never removes a global scope.** `?with_deleted=1`,
gated on `can('view-deleted-records')` (`super_admin` only), activates a
per-request `DeletedRecordsVisibility` singleton — consulted by exactly
one place, an explicit opt-in local scope
(`Model::query()->withDeletedIfRequested()`) that a list/detail
controller calls by name. Nothing else ever strips `SoftDeletingScope`
because of this flag, so a report/aggregate/export query that never calls
that scope is mechanically unaffected by it — a hard constraint, not a
convention. The tradeoff: implicit route-model binding doesn't compose
with it — a detail action needing trashed-row visibility resolves the
model manually instead of relying on implicit binding.

**Unique constraints get a generated shadow column, not a naive composite
index.** MySQL and SQLite unique indexes don't enforce uniqueness across
rows where any indexed column is `NULL`, so `unique(['col',
'deleted_at'])` alone doesn't work — two active rows would never collide.
`Blueprint::uniqueActive($column)` adds a `STORED` generated column
(`CASE WHEN deleted_at IS NULL THEN 0 ELSE id END`, not MySQL's `IF()` —
this app's test suite runs on SQLite, see `phpunit.xml`) and a composite
unique index on `[$column, $shadowColumn]`. `Modules\Core\Rules\
UniqueActive` is the form-request-facing half.

## Consequences

- No model can end up hard-deletable by omission — the build refuses to
  pass until every model has said whether it soft-deletes or has a
  reasoned exception, the same guarantee ADR 0004 gave auditing.
- `forceDelete()`/`forceDeleteQuietly()` are banned outright in
  `scripts/check-conventions.sh`, with no escape hatch — purging data, if
  ever genuinely needed, is a deliberate DBA operation, not an
  application feature.
- `.claude/rules/modules.md`'s reference to `Illuminate\Database\Eloquent\
  SoftDeletes` was updated to name `Modules\Core\Concerns\SoftDeletes`
  instead — anyone reading that file today sees the trait actually in
  use, not the one it wraps.
- See `.claude/rules/soft-deletes.md` for the day-to-day mechanics.
