# Cross-module conventions

The full boundary rule and its rationale live in
`docs/adr/0001-module-boundaries.md`; `.claude/rules/modules.md` has the
day-to-day checklist. This file covers the one seam those two don't:
**a module rendering UI that lives on a page another module owns.**

## Reading another module's data: a contract, never the model

Non-negotiable #2 (root `CLAUDE.md`): a module may not import another
(non-Core) module's Eloquent model, service, or policy directly.
Cross-module reads go through a published contract — an interface in
the owning module's own `Contracts/`, bound in that module's own
service provider — or a domain event. `Modules\Users\Contracts\
ActiveEmployeeReader` (consumed by `Modules\Employee`) and `Modules\
Employee\Contracts\ScheduleHoursReader` (consumed by `Modules\
WorkHours`) are the two worked examples of this so far — small, curated
interfaces, never a passthrough of the owning model's own query
builder.

## Rendering on another module's page: a published component, never a shared template edit

The newer case, first exercised by `Modules\WorkHours`: a module's
controls need to appear on a page a *different* module owns and
renders (the Employee schedule show page, `employee/schedules/{id}`),
because the controls' data and behaviour genuinely belong to the first
module (pushing schedule hours into `work_hours` is entirely
WorkHours's own concern), not because the two modules are meant to
merge.

**A module may render another module's published Blade component and
post to its published routes. It may not touch another module's
models, services, or policies to do it — not even to read.**

The worked example: `modules/Employee/resources/views/schedules/
show.blade.php` renders `<x-work-hours::push-toolbar>` (published under
`modules/WorkHours/resources/views/components/`) and its child
`<x-work-hours::day-checkbox>`/`<x-work-hours::employee-checkbox>`/
`<x-work-hours::cell-checkbox>` partials, and posts the selected pairs
to `work-hours.push.preview`/`work-hours.push.apply` (published in
`modules/WorkHours/routes/web.php`). The dependency direction is
explicit and one-way — **WorkHours reads Employee** (through
`ScheduleHoursReader`) **and renders on Employee's page; Employee never
references a WorkHours model, service, controller, or route by name**.
`EmployeeServiceProvider` has no `WorkHours` import anywhere.

What makes this work without coupling the two modules together:

- The owning page (Employee's) computes only *whether* to show the
  controls — an ability check (`can('manage-work-hours')`, a config
  ability WorkHours itself defined, checked by plain string name — no
  import needed) plus a condition on data the page already has
  (`$schedule->status`). It never queries a `WorkHour` row.
- Everything the rendered component needs — its own reads
  (`WorkHour::query()->where(...)` inside `cell-checkbox.blade.php`,
  for the pushed/adjusted marker), its own routes, its own Alpine state
  — lives inside the component itself, in the module that publishes
  it. The owning page passes down only plain, already-resolved values
  it already had for its own rendering (`$schedule->id`, a `Carbon`
  date, a `user_id` int) — never a model instance the component would
  then reach into.
- The published component is a real Blade view under the publishing
  module's own `resources/views/components/`, resolved automatically
  through its already-registered view namespace (`<x-work-hours::name>`
  → `work-hours::components.name`) — no new registration mechanism, the
  same `loadViewsFrom()` every module already gets from
  `ModuleServiceProvider::registerViews()`.
- The owning page's own diff stays small — a handful of one-line
  `@if ($condition) <x-other-module::thing /> @endif` insertions at the
  natural points in its existing markup, plus wrapping already-existing
  content in the published component's slot. If making this work
  requires editing more than that — reshaping the owning page's own
  data, exposing an internal accessor, hand-rolling matching CSS in two
  places — that's a sign the two modules are more coupled than a
  published-component seam should paper over, and the actual fix is a
  contract (or reconsidering whether the feature belongs in the owning
  module after all), not a bigger diff here.

A JS-bundling detail, not a boundary rule: a module with its own Alpine
component needs a line in the root `resources/js/app.js`
(`import '../../modules/{Name}/resources/js/app.js';`) — Vite has no
module-JS auto-discovery yet, so this one root-file edit is expected
for any module shipping client-side behaviour, the same way
Core/Entry/FuelVolume/Employee/WorkHours all already do it. This is not
the same thing as touching `bootstrap/providers.php`/`routes/web.php`/
`composer.json` (non-negotiable #1) — nothing about *enabling* a module
requires this edit, only a module that ships its own JS does, and only
once, not per feature.
