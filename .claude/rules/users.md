---
paths: "modules/Users/**/*.php, app/Models/User.php, **/*.blade.php"
---

# Users module conventions

Every employee has a login, every login has employee data — enforced at
the service layer (`Modules\Users\Services\UserService`), never a DB
constraint (`employee_confidential.user_id` can't reference `users.id`
until that row exists). See
`docs/adr/0006-users-and-employee-confidential.md` for the full
reasoning behind the split, Team's location, and the ability floors.

## The two-table split

- `App\Models\User` — auth, identity, contact, emergency contact,
  non-sensitive employment fields. Lives outside `modules/` (Laravel's
  default location, pre-existing) — every module may still freely
  import it, the same as `Modules\Core\Enums\Role` already does.
- `Modules\Users\Models\EmployeeConfidential` — SIN, hourly wage,
  work-authorization status/expiry, ID/work-permit file paths. **Never**
  add `employeeConfidential` to `User::$with`, never eager-load it
  globally. Load it explicitly only on a screen that genuinely needs it.
- `User::$cascadeDeletes = ['employeeConfidential']` — a trashed user's
  confidential row trashes with it, same correlation ID, same
  transaction, restorable only as part of that same operation. This is
  delete/restore lockstep only, unrelated to the eager-loading rule
  above.

## Sensitive data

- SIN uses Laravel's built-in `encrypted` cast — no custom cast class.
  Validate with `Modules\Users\Rules\Sin` (9 digits, real Luhn check).
  A SIN beginning with 9, or a work-authorization status of Work Permit/
  Study Permit, both require a status expiry date — checked cross-field
  in `Modules\Users\Http\Requests\Concerns\HasUserFormRules::withUserValidator()`,
  not as a plain rule array entry.
- Masking (`EmployeeConfidential::maskedSinNumber()`) is a pure accessor,
  no side effects. The *reveal* action
  (`UserDocumentController::revealSin()`, `view-sensitive-employee-data`)
  is what actually decrypts and returns the real value — that's the one
  path that logs a sensitive read to the audit trail. `<x-users::sin-field>`
  wires the two together: masked by default, a "Reveal" button only for
  a viewer who passes the ability (absent entirely otherwise, never
  disabled).
- `sin_number` is optional on `UpdateUserRequest` (blank = keep the
  current value) but required on `StoreUserRequest` — the same pattern
  as `password`. `UserService::confidentialAttributes()` omits the key
  entirely rather than overwriting with a blank on update.
- ID document / work permit / photo are **private-disk only**
  (`config('filesystems.disks.local')`, `storage_path('app/private')`)
  — never `public/`, never `storage:link`'d — served only through
  `UserDocumentController`'s streamed actions. The photo has a lower bar
  (self or `view-users`) than the ID/work-permit documents
  (`view-sensitive-employee-data`) since it renders app-wide as an
  avatar — see that controller's own docblock for why gating it on the
  sensitive-data ability would break a staff member's own avatar.
- Files are never deleted when a user is soft-deletes — `$cascadeDeletes`
  only trashes DB rows, never touches the stored files themselves.

## Authorization

- `Modules\Users\Policies\UserPolicy` owns every record-level rule (an
  admin can't touch a super admin, nobody deletes themselves, nobody
  deletes the last super admin — the last one is also enforced at the
  model layer, `App\Models\User::booted()`'s `deleting` guard, as a
  backstop). The *floor* (`view-users`/`manage-users`, Admin+) is a
  route-level `->middleware('can:...')` on each route in
  `modules/Users/routes/web.php` — not a module-wide `$minimumRole`,
  since this module also hosts Team routes at a lower floor
  (`manage-teams`, Manager+). See that file's own docblock.
- Role *assignment* (can this actor grant this role?) is
  `Role::assignableBy()`, checked in
  `HasUserFormRules::validateRoleAssignable()` — not a `UserPolicy`
  method. Continues the existing convention documented in
  `.claude/rules/authorization.md`.

## Team

`Modules\Users\Models\Team` — Reference tier, no `store_id` (lookup/org
data, same reasoning as `Setting`/`TaxRate`). Deleting a team with
assigned users is blocked (with the count shown), never a silent force
reassignment — see the ADR. Menu-nested under a "Tools" label
(`UsersServiceProvider`'s `tools`/`tools.teams` nav items) with no Tools
module behind it — a pure `MenuRegistry` grouping node needs no module
to exist.

## Reusable pieces added here, living in Core

`Modules\Core\Support\Format` (phone normalize/display, Canadian postal
code normalize), `Modules\Core\Enums\Country`, `Modules\Core\Rules\PostalCode`
— all deliberately Core-hosted since the address block
(`<x-address-fields>`) is reused twice already (primary + emergency
contact) and the spec calls out a third use (an Accounting vendor)
coming later. `Modules\Users\Enums\Province` stays in Users, not Core —
Core cannot depend on a business module's enum, so the country↔province
*pairing* has to live on the side that owns it.
