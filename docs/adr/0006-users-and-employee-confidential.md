# 0006. Users / EmployeeConfidential Split, and Where Teams Lives

## Status

Accepted

## Context

Phase 2 needed a real Users module: every employee has a login and every
login has employee data, including some of the most sensitive fields in
the app — SIN, hourly wage, work-authorization documents. `App\Models\User`
already loads on every authenticated request, gets serialized into the
session, and (per CLAUDE.md's own module list) will eventually ride along
in queued jobs once those exist. Putting SIN/wage columns directly on that
model means every `$hidden` omission, every stray `dd($user)` that reaches
a log aggregator, every future job payload is a potential leak — `$hidden`
is opt-out protection, and opt-out protection fails silently.

Two smaller decisions rode along: where the `Team` model/CRUD lives (the
spec's own table nominally puts it "under Tools", a module that doesn't
exist), and how `is_active` (which already gates login) relates to the new
richer employment `status` enum the spec also asks for.

## Decision

**Two tables, one employee.** `users` carries auth, identity, contact,
emergency contact, and non-sensitive employment fields. `employee_confidential`
(1:1 via `user_id`) carries SIN, hourly wage, work-authorization status/
expiry, and the ID/work-permit file paths. `App\Models\User::employeeConfidential()`
is a real relation but is **never** added to `$with`, and nothing in this
app eager-loads it globally — every screen that needs it loads it
explicitly. Both rows are created in one `DB::transaction()`, sharing one
audit correlation ID (`Modules\Users\Services\UserService`, built in the
next step) — a user can't exist without employee data and vice versa,
enforced at the service layer since a DB constraint can't require two
tables' rows to exist atomically across the gap between `users.id` being
assigned and `employee_confidential` referencing it.

**SIN uses Laravel's built-in `encrypted` cast**, not a custom `SinCast` —
there's no SIN-specific behavior beyond "encrypt at rest, decrypt on
read" that the built-in cast doesn't already do correctly, and a custom
cast would just be indirection. Masking (`•••-•••-123`) is a plain model
accessor (`maskedSinNumber()`) with no side effects; the *reveal* action
(real value, gated on `view-sensitive-employee-data`) is what logs a
sensitive read, and that's a controller/service concern, built next.

**`employee_confidential` is in `User`'s `$cascadeDeletes`.** A trashed
user's confidential row trashes with it (same correlation ID, same
transaction via `Modules\Core\Support\SoftDeleteCascade`), and only a
restore of *that same* delete operation brings it back — the standard
cascade guarantee every other parent/child pair in this app already gets.
This is delete/restore lockstep only; it's orthogonal to the eager-loading
decision above; a cascade delete never touches the private-disk files
themselves (ID/work-permit uploads), which the spec explicitly says
outlive a soft-deleted user.

**Neither table uses `BelongsToStore`.** `users` already didn't (the login
query has to find a user before a "current store" exists — a pre-existing,
documented exception). `employee_confidential` follows the same reasoning:
it's 1:1 identity data tied to a specific employee, not independently
per-store business data.

**`Team` lives in the Users module** (`Modules\Users\Models\Team`,
Reference tier, same as `Setting`/`TaxRate`/`Store`), **not Core.** An
earlier revision of this ADR hosted it in Core, reasoning that Users
needed to reference it directly and a module may only import another
module's Eloquent model if that module is Core (CLAUDE.md non-negotiable
#2). That reasoning solved a problem that doesn't actually exist here:
Team's only real consumer is Users itself, so having Users own Team
outright — rather than routing through Core to reach it — sidesteps the
boundary question entirely instead of working around it. The spec
nominally places Teams "under Tools" in the menu; that stays true only
as a menu label — `MenuRegistry` doesn't need a module behind a pure
grouping node, so `UsersServiceProvider` registers a `tools` parent key
with no route, and `tools.teams` under it, without CLAUDE.md's ban on
scaffolding a stub Tools module ever coming into play.

**Province/state is a real backed enum (`Modules\Users\Enums\Province`),
not a plain lookup array.** All 63 Canadian province/territory and US
state/DC codes fit in one flat enum with no collisions between the two
countries, with `country(): Country` mapping each case back. `Modules\Core\Enums\Country`
itself stays deliberately minimal (just the two cases + label) — Core
can't depend on a business module's enum, so the country↔province
*pairing* has to live on the Users side, not Core's.

**The employment-status enum is `Modules\Users\Enums\EmploymentStatus`,**
not a Core enum named `UserStatus` — an earlier revision put it in Core
reasoning that `App\Models\User` (outside any module) needed to cast a
column to it, the same as `Role`. Unlike `Role` (genuinely used well
beyond Users — Gates, `EnsureMinimumRole`, `Role::assignableBy()` — from
day one), employment status has exactly one real consumer today, so it
follows the "module-local unless shared" rule the same as everything
else here; `App\Models\User` importing a business module's enum for its
own `casts()` isn't a boundary violation (only module-to-module imports
are restricted), so nothing stops it doing so.

**`is_active` and `status` are two different questions, not a
duplicate.** `is_active` (pre-existing) is a plain login on/off switch an
admin can flip independently of employment reality — e.g. suspending
system access during an investigation without touching HR status. The new
`status` enum (`Active`/`OnLeave`/`Terminated`/`Suspended`) is the
employee's actual employment state. Login is blocked by either:
`!is_active` OR `status->blocksLogin()` (Terminated/Suspended) — see
`User::isBlockedFromLogin()`. Both fields stay.

**`manage-users`'s floor moved from `SuperAdmin` to `Admin`.** The
original seed value in `config/abilities.php` predated any real
requirements; the actual spec is "Admin can create/edit/delete anyone
except a super admin" — a role floor of `SuperAdmin` would have shut
admins out entirely. The record-level restriction (can't touch a super
admin, can't assign the `super_admin` role, can't delete the last one)
lives in `Modules\Users\Policies\UserPolicy` and the existing
`Role::assignableBy()`/`UserRoleService`, not in the ability map — see
`.claude/rules/authorization.md`.

**Deleting a team with assigned users is blocked, not force-reassigned.**
`TeamController::destroy()` counts assigned users and refuses with that
count in the message rather than silently nulling everyone's `team_id`.
Reassignment is a judgment call (which team do these people actually
move to?) that the system shouldn't make silently on an admin's behalf —
forcing the admin to reassign first keeps that decision visible and
deliberate, at the cost of one extra step for the rare team that
actually needs deleting.

## Consequences

- A screen that needs SIN/wage/status-in-canada must remember to load
  `employeeConfidential` explicitly — there's no automatic fallback, by
  design. A future screen that forgets simply doesn't show that data,
  rather than accidentally leaking it.
- `audit:coverage`/`softdelete:coverage` both classify `User`,
  `EmployeeConfidential`, and `Team` explicitly (`Operational`,
  `Operational`, `Reference`) — nothing here relies on the unclassified
  default.
- If Teams ever needs to be referenced by a module other than Users
  (Accounting wanting a team-based cost center, say), *that's* the point
  it should move to Core — not preemptively now.
