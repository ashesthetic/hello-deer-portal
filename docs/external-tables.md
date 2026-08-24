# External tables

Some tables in this app's database are not owned by this portal — a
different application writes to them, this portal only ever reads.
This document lists every such table, the pattern used to make it
physically read-only, and why a normal migration never touches it.

## The pattern

1. **Model** uses `Modules\Core\Concerns\ReadOnlyModel` — refuses every
   write path (`save`/`update`/`delete`/`forceDelete`/`create`/
   `forceCreate` at the instance level, and `insert`/`insertOrIgnore`/
   `insertGetId`/`truncate`/a bulk `->update()`/`->delete()` on
   `::query()` at the query-builder level) by throwing
   `Modules\Core\Exceptions\ReadOnlyModelException` — never a silent
   no-op. See that trait's own docblock for the full mechanism.
2. **`#[NotAudited('read-only external table')]`** — nothing is ever
   written here for the audit listener to observe in the first place.
3. **`#[NotSoftDeleted('external table, not owned by this app')]`** —
   same reasoning; soft-delete tracks *this app's* deletions, and this
   app never deletes anything in one of these tables.
4. **No production migration.** This app's own `database/migrations/`
   never creates or alters the table — see "Schema ownership" below
   for how a test suite gets a schema to run against anyway.
5. **No CRUD controller, no create/edit/delete routes.** Only reads —
   direct queries for internal use, or a narrow read-only HTTP endpoint
   (e.g. an options list for a `<x-form.multiselect>`) where a screen
   genuinely needs one.
6. **A published contract** (`Contracts/{Name}RepositoryContract`) is
   what other code depends on instead of touching the Eloquent model
   directly, per `docs/adr/0001-module-boundaries.md` — write
   protection already lives at the model layer regardless of which
   path a caller takes, so the contract's job here is a stable,
   discoverable seam, not an additional safety mechanism.

## `pb_departments`

- **Owned by:** an external POS/back-office system (name TBD — to be
  filled in). This portal does not run it, does not have credentials
  to it, and cannot write back to it.
- **Import:** manual, on a schedule controlled entirely by whoever
  operates that system — not triggered by anything in this app, not
  on any cron this app owns.
- **The schema can change without warning.** A column can be added,
  renamed, resized, or dropped by the next import with no notice to
  this codebase. Treat every column as "true as of the introspection
  below," not as a guarantee.
- **Model:** `Modules\Entry\Models\Department`.
- **Contract:** `Modules\Entry\Contracts\DepartmentRepositoryContract`,
  implemented by `Modules\Entry\Repositories\DepartmentRepository`,
  bound in `EntryServiceProvider::register()`.
- **Access:** `GET /entry/departments/options` (`entry.departments.options`),
  gated on `manage-sections` — the same ability the Sections screen
  itself will require (Phase 3). Returns `[department_number =>
  trimmed description]`, the shape `<x-form.select>`/
  `<x-form.multiselect>` expect directly.
- **No foreign key anywhere points at this table.** A future Sections
  ↔ Department pivot deliberately omits the FK constraint — the
  manual reimport can delete or renumber a department out from under
  an existing pivot row at any time, and a constraint would either
  block that import or cascade-delete data this app owns. See that
  feature's own migration for the full reasoning.

### Introspected schema

Captured via `SHOW CREATE TABLE pb_departments` against the real,
already-populated local database (`portal_dev`) — not guessed. 81 rows
present at the time of writing.

```sql
CREATE TABLE `pb_departments` (
  `department_number` varchar(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(18) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shift_report_flag` tinyint(1) NOT NULL DEFAULT '0',
  `sales_summary_report` tinyint(1) NOT NULL DEFAULT '0',
  `owner` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bt9000_inventory_control` tinyint(1) DEFAULT NULL,
  `conexxus_product_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gift_card_department` tinyint(1) DEFAULT NULL,
  `age_requirements` tinyint unsigned DEFAULT NULL,
  `default_item` varchar(13) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`department_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
```

Notes on the shape, since it's unlike every other table in this app:

- **The primary key is `department_number` (a string, e.g.
  `"000002"`) — there is no surrogate auto-increment `id`.**
  `Department::$primaryKey`/`$incrementing`/`$keyType` are all
  overridden to match. Anything referencing a department (a future
  Sections pivot) stores this string, not an integer.
- **No `store_id`.** A single shared lookup table across every store,
  the same reasoning `tax_rates`/`settings` already use, not per-store
  data — see `.claude/rules/migrations.md`'s exception note.
- **`description` is fixed-width, padded to 18 characters with
  trailing spaces** by the source system's export (e.g.
  `"DAIRY             "`). `Department::description` trims it on read
  via an Eloquent attribute accessor — every consumer gets the trimmed
  value automatically, nothing downstream needs to remember to do it
  itself.
- **`created_at`/`updated_at` exist and are nullable** — no `ON
  UPDATE CURRENT_TIMESTAMP`, just plain nullable timestamps set (or
  not) by whatever wrote the row. Eloquent's default timestamp
  handling works fine for *reading* them; nothing ever writes them
  from this app either way.
- Every other column (`owner`, `bt9000_inventory_control`,
  `conexxus_product_code`, `gift_card_department`, `age_requirements`,
  `default_item`) is nullable and not yet used by anything in this
  app — present in the model's casts (booleans/integer typed
  correctly) so a future feature can read them without re-introspecting.

### Schema ownership — how tests get a schema without a production migration

`modules/Entry/database/migrations/2026_08_24_010925_create_pb_departments_table_for_testing_only.php`
creates the table — but only when `app()->environment('testing')` is
true; both `up()` and `down()` return immediately otherwise. This
means:

- **Local dev** (`portal_dev`) never has this migration run against
  it in practice — the table's already there, manually imported, the
  exact way it arrives in every real environment. Running `php
  artisan migrate` locally is a no-op for this table.
- **`testing`** (SQLite in-memory, wiped fresh per `phpunit.xml`) is
  the *only* environment this migration actually creates anything in
  — giving `Modules\Entry\Database\Factories\DepartmentFactory` and
  the feature test suite a real table to work against.
- **Production** never runs this migration's `up()` for real either —
  same guard, same no-op.

Seeding a row for a test can't go through the ordinary
`Department::factory()->create()` — `ReadOnlyModel` blocks that by
design, factory-driven or not. Use
`Department::factory()->createRaw()` instead: it writes through
`DB::table('pb_departments')->insert(...)` directly, never through the
`Department` model at all — exactly how the table's real data actually
arrives (an external process writing to the table directly, never
through this app's ORM).

See `modules/Entry/tests/Unit/DepartmentReadOnlyTest.php` for proof
every write path throws, and
`modules/Entry/tests/Feature/DepartmentTestOnlyMigrationTest.php` for
proof the migration guard actually fires (not just reads correctly).
