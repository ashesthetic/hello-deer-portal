# Utilities

Hand-maintained index of reusable, cross-cutting utilities. (No
`php artisan utils:index` generator exists yet in this repo — this file
is maintained by hand until one does.)

## Roles and abilities (`Modules\Core\Enums\Role`)

- `Role::level()` / `Role::label()` / `Role::atLeast()` — the role
  hierarchy: `staff` (10) < `manager` (20) < `admin` (30) <
  `super_admin` (40).
- `Role::assignableBy(Role $actor): array<int, Role>` — static; every
  role `$actor` may grant.
- `Role::color()` / `Role::badge()` — UI color + full Tailwind class
  triplet for `<x-role-badge>`.
- `config('abilities')` — ability-name => minimum `Role` map, extended
  per-module via that module's own `config/{module}.php` `'abilities'`
  key. Registered as Gates by `CoreServiceProvider`.
- `EnsureMinimumRole` middleware, alias `role.min:{role}` — gate a whole
  route or group by role floor. A module gates its whole route group by
  setting `protected ?Role $minimumRole = Role::Manager;` on its own
  `ServiceProvider`.
- `Modules\Core\Services\UserRoleService::changeRole()` — the only
  sanctioned way to change a user's role; enforces every safety rail
  (no self-demotion, can't demote/delete the last super_admin, can't
  grant above your own level) and writes an audit record. Not wired to
  any route yet (no Users module exists) — see
  `Modules\Core\Http\Requests\ChangeUserRoleRequest` for the reusable
  validation half.
- `Modules\Core\Support\MenuRegistry::forUser($user)` — the ability-
  filtered, two-level, per-role-cached nav tree for the sidebar/bottom
  nav; `MenuRegistry::breadcrumbs($routeName, $role)` derives a
  breadcrumb trail from the same tree (`<x-breadcrumbs />` renders it
  automatically). See `.claude/rules/navigation.md` for the full
  convention.
- See `.claude/rules/authorization.md` for the full convention.

## Auditing (`Modules\Core\Listeners\AuditEloquentEvents` and friends)

- Automatic — a global `eloquent.*` listener audits every model, no
  trait. Declare a tier with `#[Modules\Core\Attributes\Audited(Modules\Core\Enums\AuditTier::...)]`
  (`Financial`/`Operational`/`Reference`) or opt out with
  `#[Modules\Core\Attributes\NotAudited('reason')]`. No attribute at all
  still audits (`AuditTier::Operational`), flagged `UNCLASSIFIED` by
  `audit:coverage` until classified.
- `php artisan audit:coverage` / `--check` — lists every model's tier;
  `--check` fails (wired into `composer check`) on any unclassified one.
- `php artisan audit:purge-reference` — deletes Reference-tier rows past
  their 12-month retention window; scheduled daily in `routes/console.php`.
- `Modules\Core\Models\Audit::disableFor(fn () => ...)` — scoped
  auditing suppression for seeders/bulk setup. `Audit::snapshot($model)`
  — a full immutable snapshot at settlement/lock time (see
  `Modules\Core\Contracts\Settleable`).
- `Modules\Core\Support\AuditValueResolver::resolve($modelClass, $column, $rawValue)`
  — render-time raw-value → display-string resolution (money/fuel/date/
  enum/boolean casts, foreign-key label lookup), used by the history UI.
- `<x-audit-history :subject="$record" />` — per-record history, gated
  on `can('view-audit-history')`. `/audit-log` — the global browser
  (hosted in Core, not a "Tools" module), gated on `can('view-audit-log')`.
- See `.claude/rules/auditing.md` for the full convention and
  `docs/adr/0004-audit-tiers-and-correlation.md` for why.

## Form components (`modules/Core/resources/views/components/form/`)

- `x-form.input` / `x-form.textarea` / `x-form.select` /
  `x-form.multiselect` / `x-form.date` / `x-form.money` / `x-form.file`
  / `x-form.checkbox` / `x-form.radio` / `x-form.toggle` /
  `x-form.section` / `x-form.actions` — every form field in the app,
  no exceptions. Each handles label/required-marker/help-text/
  validation-error/`old()`/name-id-wiring/disabled-readonly/touch-target
  sizing on its own; the calling code is one line.
- `x-form.multiselect` is Alpine-only (`Alpine.data('formMultiselect',
  ...)`, `modules/Core/resources/js/form-multiselect.js`) — searchable,
  chip-based, a full-height bottom sheet on mobile, an inline dropdown
  on desktop. No new JS dependency.
- `Modules\Core\Support\AppDate::forDateInput(?DateTimeInterface): ?string`
  — the one sanctioned way to get an HTML5 `<input type="date">` value
  from a date-cast model attribute; pairs with `x-form.date`.
- `scripts/check-conventions.sh` (`composer check`) bans a raw
  `<input>`/`<select>`/`<textarea>`/submit-`<button>` in any Blade view
  outside `modules/Core/resources/views/components/form/` itself.
- `/dev/components` (local environment only) — a live gallery of every
  component in every state.
- See `.claude/rules/forms.md` for the full component list and a usage
  example each.

## Read-only external tables (`Modules\Core\Concerns\ReadOnlyModel` and friends)

- `Modules\Core\Concerns\ReadOnlyModel` — for a model backed by a table
  another application owns and manually re-imports (this app never
  writes to it). Throws `Modules\Core\Exceptions\ReadOnlyModelException`
  on every write path: `save`/`update`/`delete`/`forceDelete`/`create`/
  `forceCreate` at the model-instance level, and `insert`/
  `insertOrIgnore`/`insertGetId`/`truncate`/a bulk `->update()`/
  `->delete()` on `::query()` at the query-builder level (via
  `Modules\Core\Support\ReadOnlyEloquentBuilder`) — never a silent
  no-op. Pairs with `#[NotAudited(...)]`, `#[NotSoftDeleted(...)]`, and
  skips `BelongsToStore`/`SoftDeletes` entirely.
- `Modules\Entry\Models\Department` (`pb_departments`) is the first
  real example — see `docs/external-tables.md` for the full pattern,
  the introspected schema, and how a test-only migration gives the
  test suite a schema without ever touching production.
- See `.claude/rules/modules.md` for the convention summary.

## Soft deletes (`Modules\Core\Concerns\SoftDeletes` and friends)

- Every model uses `Modules\Core\Concerns\SoftDeletes` (not Illuminate's
  own trait directly) — adds `deleted_by`, `$cascadeDeletes`, and
  `deleteWithReason()` on top of ordinary soft deletes. Opt out only with
  a reasoned `#[Modules\Core\Attributes\NotSoftDeleted('reason')]`.
- `php artisan softdelete:coverage` / `--check` — lists every model's
  soft-delete status; `--check` fails (wired into `composer check`) on
  any model missing both the trait and a reasoned exception.
- `$model->deleteWithReason('...')` — the sanctioned way to delete a
  Financial-tier model; a bare `->delete()` on one throws
  `MissingDeletionReasonException`. The reason lands on the audit row's
  `reason` column.
- `protected array $cascadeDeletes = ['relation', ...]` — sweeps
  delete/restore to named relations, sharing one correlation ID with the
  parent; restore only brings back children deleted in that same
  operation (`Modules\Core\Support\SoftDeleteCascade`).
- `?with_deleted=1` — per-request, `super_admin`-only (`can('view-deleted-records')`)
  visibility flag, stripped for anyone else by
  `Modules\Core\Http\Middleware\ResolveDeletedRecordsVisibility`.
  `Model::query()->withDeletedIfRequested()` is its only touchpoint — an
  explicit opt-in scope, never a global scope removal, so a report/
  aggregate/export that doesn't call it is structurally unaffected.
  `<x-deleted-records-banner />` / `<x-deleted-badge :record="$row" />`
  for the UI half.
- `Blueprint::uniqueActive($column)` migration macro +
  `Modules\Core\Rules\UniqueActive::rule()` form-request rule — the
  unique-constraint-with-soft-deletes fix (active rows only).
- See `.claude/rules/soft-deletes.md` for the full convention and
  `docs/adr/0005-soft-delete-and-visibility.md` for why.
