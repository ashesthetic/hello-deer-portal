---
paths: "modules/**/*.php, app/**/*.php, **/*.blade.php"
---

# Soft-delete conventions

Nothing is ever deleted from this system. Every model soft-deletes, and
that's build-enforced the same way auditing is (see
`.claude/rules/auditing.md`): automatic coverage, forced classification,
and `composer check` refusing to pass the moment a model exists without an
explicit choice. Two failure modes this is designed against: a model that
quietly ends up hard-deletable, and deleted data leaking somewhere it must
never appear (a report, an aggregate, an export).

## Coverage

Every model uses `Modules\Core\Concerns\SoftDeletes` — **not**
`Illuminate\Database\Eloquent\SoftDeletes` directly (see "The trait", below,
for why). A model may opt out only with a reasoned
`#[Modules\Core\Attributes\NotSoftDeleted('reason')]` — an empty reason
throws. Legitimate cases are pivot tables and framework-internal models —
very few; `Modules\Core\Models\Audit` (already append-only, already blocks
update/delete) is the one example in this codebase.

```php
// Right — every business-data model:
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;

final class Invoice extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;
}
```

`implements SoftDeletable` (a one-method marker interface — `restore(): bool`) always goes with the trait — `module:make-model` scaffolds both together. It's not what `softdelete:coverage` checks (that's trait usage), it's what makes `Modules\Core\Support\SoftDeleteCascade`'s restore-scoping type-check: a `$cascadeDeletes` relation's related model is resolved dynamically, so static analysis has no other way to know a cascade child can be restored.

```php
// Right — a deliberate, reasoned exclusion:
#[NotSoftDeleted('Append-only audit trail — already blocks update/delete, so it can never be soft-deleted either.')]
final class Audit extends Model { /* ... */ }

// Wrong — `softdelete:coverage --check` (wired into `composer check`)
// fails the build until this is either trait'd or opted out:
final class NewThing extends Model { /* ... */ }
```

`php artisan softdelete:coverage` lists every model's status; `--check`
exits non-zero on any `MISSING`. `module:make-model` already scaffolds the
trait — don't drop it without a specific, commented reason.

## The trait

`Modules\Core\Concerns\SoftDeletes` (same trait name as Illuminate's own,
so `use SoftDeletes;` call sites barely change) wraps Laravel's trait and
adds:

- **`deleted_by`**, populated automatically from the same actor-resolution
  chain the audit system uses (`Modules\Core\Support\AuditActor`) — set
  atomically with `deleted_at`, not as a separate write. Every soft-deletable
  table has a `deleted_by` column alongside `deleted_at`
  (`$table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();`
  — `module:make-migration`'s stub already includes it).
- **`$cascadeDeletes`** — see "Cascades", below.
- **`deleteWithReason()`** — see "Deletion reasons", below.
- **`scopeWithDeletedIfRequested()`** — the visibility flag's only
  touchpoint, see "The visibility flag", below.

Why not the bare Illuminate trait: `runSoftDelete()` builds its own raw
query-builder `update()` that only ever touches `deleted_at`/`updated_at` —
it does **not** flush other dirty attributes, so setting `$model->deleted_by`
in a `deleting` listener would silently never persist. Core's trait fully
reimplements `runSoftDelete()`/`restore()` to include it atomically.

## Deletion reasons (Financial tier)

A Financial-tier model (`#[Audited(AuditTier::Financial)]`) requires a
reason on delete — a bare `->delete()` throws
`Modules\Core\Exceptions\MissingDeletionReasonException`:

```php
// Wrong — throws MissingDeletionReasonException:
$invoice->delete();

// Right — the reason lands on the audit row's `reason` column:
$invoice->deleteWithReason('Duplicate entry, vendor refunded in cash');
```

A Financial-tier child swept into a cascade under a non-Financial parent
still requires the **parent's** own call to go through `deleteWithReason()`
— the reason context stays open for the whole cascaded transaction, so the
child inherits it for free, but the parent must have supplied one.

## Cascades

Name the relations that follow a parent's delete/restore:

```php
final class DemoExpense extends Model
{
    use BelongsToStore, SoftDeletes;

    protected array $cascadeDeletes = ['lineItems'];
}
```

Deleting the parent soft-deletes every named relation's rows, all sharing
one `correlation_id` (the same one `Modules\Core\Http\Middleware\
StampCorrelationId` already stamps per request/console command — no new ID
mechanism). Restoring the parent restores **only** children deleted in that
same operation — identified by matching that correlation_id on the child's
own `deleted` audit row — never a child deleted separately, earlier, on its
own. Both directions run inside one `DB::transaction()`
(`Modules\Core\Support\SoftDeleteCascade`); a mid-cascade failure aborts the
parent's own delete/restore too, not just the children.

## The visibility flag

`?with_deleted=1` — per-request only, never a session value, a cookie, or a
user preference. Gated on `can('view-deleted-records')` (`super_admin`
only, `config/abilities.php`); for anyone else,
`Modules\Core\Http\Middleware\ResolveDeletedRecordsVisibility` strips the
parameter entirely rather than 403ing, so a shared/bookmarked URL just
silently behaves like nobody added it. Every activation is logged to the
audit trail (a sensitive read).

**The flag is never consulted by a global scope removal.** The only
touchpoint is an explicit, opt-in local scope:

```php
// A list/detail controller opts a SPECIFIC query in:
$items = DemoExpense::query()->withDeletedIfRequested()->paginate();

// A report/aggregate/export never calls it, so it's mechanically
// unaffected by the flag — not just conventionally so:
$total = DemoExpense::query()->sum('amount_cents');
```

Implicit route-model binding does **not** compose with this — a
`edit(DemoExpense $demoExpense)`-style method never passes through the
scope. A detail action that needs to show a trashed row resolves the model
manually instead:

```php
// Wrong — implicit binding never sees a trashed row, flag or not:
public function edit(DemoExpense $demoExpense) { /* ... */ }

// Right:
public function edit(int $id)
{
    $demoExpense = DemoExpense::query()->withDeletedIfRequested()->findOrFail($id);
}
```

`<x-deleted-records-banner />` (already included once in `<x-layouts.app>`)
renders a full-width warning banner with a one-tap exit while the flag is
active. `<x-deleted-badge :record="$row" />` marks a trashed row visually —
policies deny `update`/`delete` on a trashed record, so `restore` (gated on
the same ability) is the only action ever available on one.

## The two standard soft-delete bugs

**Unique constraints.** MySQL and SQLite unique indexes don't enforce
uniqueness across rows where any indexed column is `NULL` — a naive
`unique(['col', 'deleted_at'])` composite does **not** work, since two
active rows (both `deleted_at IS NULL`) wouldn't collide. Use
`Blueprint::uniqueActive($column)` instead — a `CASE WHEN deleted_at IS NULL
THEN 0 ELSE NULL END` `STORED` generated shadow column, unique-indexed
alongside the real column: every active row gets the same real,
collision-checked `0` (so two active rows with the same value genuinely
collide), while a trashed row's shadow value is `NULL` — deliberately
reusing the exact NULL-bypasses-uniqueness behavior the naive composite
above gets wrong, just applied to the trashed side instead of the
active side, so any number of trashed rows can share a value with no
possible false-positive collision. (An earlier version used the row's
own `id` instead of `NULL` for the trashed branch — reverted: MySQL
unconditionally rejects a generated column that refers to an
AUTO_INCREMENT column, so that version only ever worked on SQLite.
`NULL` needs no row-identifying value at all, so it sidesteps the
restriction rather than working around it.)

```php
Schema::table('settings', function (Blueprint $table): void {
    $table->dropUnique(['key']);
    $table->softDeletes(); // must run before uniqueActive() — it references deleted_at
    $table->uniqueActive('key');
});
```

For form-request validation, use `Modules\Core\Rules\UniqueActive::rule()`
(a `whereNull('deleted_at')`-scoped `Rule::unique()`), not a bare
`Rule::unique()`:

```php
$request->validate([
    'email' => ['required', 'email', UniqueActive::rule('users', 'email', $user?->id)],
]);
```

**Broken display relations.** A `belongsTo()` used only for display (a
vendor name on an invoice) chains `->withTrashed()` so a soft-deleted vendor
still renders:

```php
// Right — a trashed vendor still shows its name on old invoices:
public function vendor(): BelongsTo
{
    return $this->belongsTo(Vendor::class)->withTrashed();
}
```

A *selection* list for a new record (a "choose a vendor" dropdown) stays a
plain, unscoped query — never touches trashed rows — so a deleted vendor
can never be newly assigned:

```php
// Right — a plain query for a "new record" select input:
$vendors = Vendor::query()->orderBy('name')->get();
```

## Hard deletes are banned outright

`->forceDelete()`/`->forceDeleteQuietly()` and bulk `->delete()` on a query
builder are both banned by `scripts/check-conventions.sh` (`composer
check` runs it) — no escape hatch except a not-yet-built `super_admin`-only
maintenance command. Purging data, if ever genuinely needed, is a deliberate
DBA operation against the database directly — never an application
feature.
