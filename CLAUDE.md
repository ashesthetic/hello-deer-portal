# Hello Deer Portal

Internal management app for Hello Deer Convenience Store & Gas Station
(Alberta, Canada). Laravel 13, Blade + Tailwind v4 + Alpine.js via Vite, no
SPA framework. Local dev over HTTPS via Valet at
`https://portal.hellodeer.test`. See `.claude/rules/` for path-scoped
conventions, `docs/adr/` for why things are built the way they are, and
`README.md` for setup.

## Non-negotiables

1. **Adding a module never touches a core file.** No editing
   `bootstrap/providers.php`, `routes/web.php`, or `composer.json` to add
   a module. If you find yourself about to edit one of those for a new
   module, stop — something's wrong with the approach, not with the rule.
2. **A module may not import another module's Eloquent model directly.**
   Core is the one exception — every module may depend on Core. Otherwise:
   a published contract (`Contracts/` interface) or a domain event. See
   `docs/adr/0001-module-boundaries.md`.
3. **Money is always integer cents, never a float.** Use
   `Modules\Core\ValueObjects\Money` + `MoneyCast`, never a raw decimal
   column. Fuel volume/price are integer-scaled to 3 decimals the same
   way (`FuelVolume`, `FuelPrice`) — a per-litre price is mills
   (thousandths of a dollar), not cents, since pump pricing carries a
   tenth-of-a-cent digit cents would silently truncate. See
   `docs/adr/0003-money-and-audit-trail.md` and `.claude/rules/money.md`
   for the full storage/model/view/display chain. Any other exact
   quantity (a tank dip reading, e.g.) follows the same scaled-integer/
   value-object/cast/`x-form.*` shape at whatever scale it needs — see
   `.claude/rules/quantities.md`. Payroll math (CPP/CPP2/EI/federal/
   Alberta tax) is the same discipline taken furthest — integer cents
   with zero floats anywhere, including intermediates, and a rate table
   versioned per tax year rather than a "current year" constant — see
   `.claude/rules/payroll.md`.
4. **Every business-data model uses `BelongsToStore` and `SoftDeletes`
   together.** Nothing is ever hard-deleted — `forceDelete()` is banned
   outright, for every model, with no escape hatch. `module:make-model`
   scaffolds this pair by default (`Modules\Core\Concerns\SoftDeletes`,
   never `Illuminate\Database\Eloquent\SoftDeletes` directly — see
   `.claude/rules/soft-deletes.md`), and `composer check` fails the build
   (`softdelete:coverage --check`) the moment a model goes without either
   the trait or a reasoned `#[NotSoftDeleted]` exception, so a new model
   can never quietly end up hard-deletable. Auditing is separate and
   automatic — see the next point.
5. **Auditing is automatic — there's no trait to remember.** A global
   Eloquent listener audits every model's create/update/delete/restore/
   force-delete the moment it happens, present and future. The only
   per-model action is declaring a tier —
   `#[Audited(AuditTier::Financial)]` / `#[Audited(AuditTier::Reference)]`,
   or nothing for the Operational default — and `composer check` fails
   the build (`audit:coverage --check`) the moment a model goes
   unclassified, so nothing is silently unaudited. See
   `.claude/rules/auditing.md`.
6. **This app stores and displays Alberta time only.** One store, one
   province — there is no UTC storage layer and no second timezone
   anywhere in the stack. `config('app.timezone')` and
   `config('core.timezone')` are both `America/Edmonton`; nothing
   converts between zones because there is only ever the one. See
   `.claude/rules/datetime.md`.
7. **A shift/business day is not a calendar day.** Use
   `Modules\Core\Services\BusinessDayResolver`, never `Carbon::today()`,
   for anything shift-scoped.

## Dates and times

Formatting, parsing, and range logic all funnel through
`Modules\Core\Support\AppDate` — Carbon macros
(`$record->created_at->dateMedium()`), `<x-datetime>`, and the `$dt`
Alpine magic all delegate to it. Never `whereDate()`, `Carbon::today()`/
bare `today()`, a raw `date()` call, or an ad-hoc `->format()` on a
Carbon instance outside that one file — `composer check` runs
`scripts/check-dates.sh` to catch these. A shift/financial table (one
whose records key off a business day, not a calendar day) gets a
`business_date` column via `Modules\Core\Concerns\HasBusinessDate` +
`Modules\Core\Casts\BusinessDateCast`, derived through
`BusinessDayResolver` (non-negotiable #7), never the row's insert date.
See `.claude/rules/datetime.md` for the full format table.

## Roles and abilities

Four fixed roles (`staff` < `manager` < `admin` < `super_admin`),
numerically leveled via `Modules\Core\Enums\Role`. Every authorization
check goes through `can('ability-name')`/`Gate` against
`config/abilities.php` — never a direct role comparison outside
`Role.php`, `User.php`'s own helpers, and `UserRoleService`.
`composer check` runs `scripts/check-conventions.sh` to catch these.
See `.claude/rules/authorization.md` for the full table and the
module-ability-contribution pattern.

## Stack

- Laravel 13, PHP 8.3+, MySQL, Pest 4
- `brick/money` (Money value object), a hand-rolled four-role hierarchy
  (`Modules\Core\Enums\Role` + `config/abilities.php`, no permissions
  table — see `.claude/rules/authorization.md`), `predis/predis`
  (Redis client — no phpredis extension assumed)
- Tailwind v4 (`@tailwindcss/vite`), Alpine.js, `laravel-vite-plugin`

## Common commands

```
php artisan module:make {Name}                       # scaffold a new module
php artisan module:make-controller {Module} {Name}
php artisan module:make-model {Module} {Name}         # includes BelongsToStore, SoftDeletes, an Operational audit tier
php artisan module:make-service {Module} {Name}
php artisan module:make-migration {Module} {name} --create=table
php artisan module:list / module:enable / module:disable
php artisan module:cache / module:clear               # cache the module manifest (run module:cache before deploying)

php artisan migrate                                   # picks up every enabled module's migrations automatically
php artisan test                                      # runs the app's tests + every module's modules/*/tests

composer check                                        # Pint (check) + PHPStan + full test suite — run before committing
vendor/bin/pint                                       # auto-fix formatting
vendor/bin/phpstan analyse                             # level 5, see phpstan.neon for the path to raising it
```

## Where things go

Everything module-specific lives under `modules/{Name}/` — controllers,
models, services, routes, migrations, views, tests, config, translations.
`modules/Core/` is the one module everything else may depend on: base
classes, the module system itself, shared UI components, money/tax/
timezone/multi-store primitives, auth scaffolding. `modules/Demo/` is a
disposable module proving the pattern end to end — safe to delete once
you've internalized how a real module (index/create/edit/delete, a
service, a policy, a migration, a factory, a feature test) is put together.

A module's `routes/web.php` and `routes/api.php` are wrapped centrally
(web+auth middleware, a kebab-case URL/route-name prefix) by
`Modules\Core\Support\ModuleServiceProvider` — a route file itself should
never carry its own middleware/prefix boilerplate.

A module contributes to the bottom nav (mobile) / sidebar (desktop) via
its service provider's `$navItems` property — never by editing Core's
layout directly. See `Modules\Core\Support\MenuRegistry` and
`.claude/rules/navigation.md`.

## Conventions

- PHP: `declare(strict_types=1)` everywhere (enforced by Pint), typed
  properties/params/returns.
- Every module class lives under `Modules\{Name}\` — `src/` for
  controllers/models/services/etc., `database/factories` and
  `database/seeders` as siblings of `src/`, not nested inside it (see
  `docs/adr/0002-module-autoloading.md` for why the split matters).
- Views are namespaced per module: `{module-kebab}::path.to.view`, e.g.
  `entry::daily-data.index`.
- Shared Blade components (`x-card`, `x-button`, `x-table`, `x-modal`,
  `x-empty-state`, `x-page-header`, `x-toast`, `x-datetime`) live in
  Core and are used bare, without a namespace prefix. Every form field
  uses the `x-form.*` library (`x-form.input`, `x-form.select`,
  `x-form.multiselect`, `x-form.money`, etc.) — no module writes a raw
  `<input>`/`<select>`/`<textarea>`/submit-`<button>`; see
  `.claude/rules/forms.md`.
- Mobile-first: bottom nav on small screens, sidebar on desktop, touch
  targets ≥44px (`min-h-11 min-w-11`), numeric inputs use
  `inputmode="decimal"` / `"numeric"`. See `.claude/rules/blade-ui.md`.
- A financial record referencing a table this app doesn't own (or its
  own data, when the record must survive that data changing shape
  later) snapshots the display fields and the derived grouping at write
  time rather than looking them up live on every read. See
  `.claude/rules/snapshotting.md`.

## Out of scope right now

Accounting, Reports, Tools (as an actual module — see Teams, below, for
why "Tools" in the menu isn't one) don't exist yet — this skeleton's
only job is proving they can drop in later without touching a core file.
Don't scaffold stub modules for them ahead of time.

`Entry` and `Users` are both real, full features now. `Entry` started as
scaffolding in Phase 1 of the navigation work (a `daily-data` route with
a "coming soon" placeholder, there to exercise two-level menu nesting
with a genuine module) but has since grown into two real features:
Sections (a department-to-section grouping) and Daily Data (a store's
daily till/shift reconciliation — see `docs/modules/daily-data.md`),
both Admin-and-above only. `FuelVolume` is a real, full, standalone
module (not scaffolded under Entry, despite reading the same tanks
Daily Data's own fuel sales panel does) — a store's daily tank-gauge
reconciliation, the first module staff can write to, not just read; see
`docs/modules/fuel-volume.md`. `Users` is a real, full feature (Phase 2) —
user management + `employee_confidential`. Teams (nominally "under
Tools" in the menu) is **not** a Tools module — it's Core-hosted-in-
spirit but actually lives under `Modules\Users\Models\Team` (this line
was previously stale, claiming `Modules\Core\Models\Team`), the same
"a real feature with nowhere else to live without prematurely
scaffolding the module it'll eventually belong to" reasoning
`registerAuditRoutes()` already uses for the audit log. `Employee` is a
real, full, standalone module (singular, not "Employees" — this line
was previously stale too) — its first feature is a weekly staff
Schedule (shifts may cross midnight, one schedule per store per week,
Manager+ to write, Admin+ once a week has ended, staff+ see only a
published week); see `docs/modules/employee-schedule.md`. It reads
`App\Models\User` only through `Modules\Users\Contracts\ActiveEmployeeReader`,
never the model or `Modules\Users\*` directly, per non-negotiable #2.
`Paystubs` is a real, full, standalone module — semi-monthly CPP/CPP2/
EI/federal/Alberta payroll for hourly employees, Admin+ only
(`paystubs.view`/`paystubs.generate`/`paystubs.void`). Its own nav items
nest under Employee's root menu item rather than getting a root item of
their own (`Modules\Paystubs\Providers\PaystubsServiceProvider`'s own
`$navItems` docblock explains why — two sibling children, not a third
nav level). It reads worked minutes through `Modules\WorkHours\Contracts\
PaystubHoursReader` and employee/wage/SIN data through three small
`Modules\Users\Contracts\*` interfaces
(`ActiveEmployeeReader`/`EmployeeWageReader`/`MaskedSinReader`), never
those modules' models directly. See `.claude/rules/payroll.md` for the
full set of payroll-specific conventions this module established, and
`docs/payroll/legacy-findings.md` + `docs/payroll/phase-1-plan.md` for
the legacy-system reconnaissance and schema decisions the whole module
was built against — both are the permanent audit trail for why the tax
math is what it is, not just a build log to delete afterward.
