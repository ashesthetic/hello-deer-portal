# Table conventions

`<x-table>` (`.claude/rules/blade-ui.md`) is the default for any plain
list — a real `<table>` on desktop, stacked `<x-card>`s on mobile,
automatically. It has no concept of a frozen column or a sticky header,
because almost nothing in this app needs one: a plain list scrolls
*vertically* with the page, never sideways.

## When a genuine 2D grid is the right call instead

A small number of screens are a real matrix — one axis is a fixed
identity column (an employee, an account) that has to stay in view
while the other axis (days of a week, months of a year) scrolls
sideways because it doesn't fit a phone's width. `<x-table>`'s
stacked-card mobile fallback doesn't work for this shape at all — a
week's 7 columns collapsed into a vertical `<dl>` per employee loses
the at-a-glance "which days" structure the grid exists to show. This is
the one case that hand-rolls a `<table>` instead of using `<x-table>`.

`Modules\Employee`'s Schedule is the reference implementation — both
the interactive editor (`edit.blade.php`, Alpine-driven) and the
read-only detail view (`show.blade.php`, plain Blade loops) use the
identical structural CSS, so copy whichever one matches what you're
building (editable vs. read-only) rather than re-deriving the pattern.

## The structure

One `<table>`, always — not a different layout per breakpoint. A single
wrapping scroll container is the only thing that scrolls sideways:

```blade
<div class="overflow-x-auto rounded-lg border border-gray-200">
    <table class="w-full border-collapse text-sm">
        ...
    </table>
</div>
```

- **Corner cell** (`<th>` at row 0, col 0) — `sticky left-0 top-0 z-20`.
  Highest z-index of anything in the grid: it's stacked on top of both
  the frozen column below it and the sticky header row beside it, so
  it's the one cell most likely to render wrong (a missing `z-20`, or
  a `bg-white` that doesn't quite match its neighbours, shows up here
  first). Always give it an opaque background — a transparent sticky
  cell lets scrolled content show through underneath it.
- **Header row** (day-of-week columns) — `sticky top-0 z-10`, opaque
  background.
- **Frozen column** (the identity column, e.g. employee name) — every
  `<td>` in that column gets `sticky left-0 z-10`, opaque background.
- **Totals column**, if there is one — sits at the *end* of the
  scrollable region and is deliberately **not** sticky. It's read
  by scrolling to it, the same as any other data column; freezing it
  too would fight the frozen identity column for screen space on a
  narrow viewport.
- **Totals row** (`<tfoot>`), if there is one — its own leading label
  cell is `sticky left-0 bottom-0 z-10` (frozen to the same edge as the
  identity column, pinned to the bottom of the scroll region instead of
  the top).

## The one bug this pattern is fragile to

A flex-item ancestor's default `min-width` is `auto`, not `0` — a flex
item refuses to shrink narrower than its own content's intrinsic width
unless told otherwise. A wide table inside `overflow-x-auto` does
**not** protect the page from horizontal scroll on its own: without an
explicit `min-w-0` on every flex-item ancestor between the table and
the page root, the table's intrinsic width forces the whole flex
column — and with it the page itself — wider than the viewport instead
of scrolling inside its own container. This bit the Schedule editor for
real during its own build (1152px of page-level overflow at 380px
before the fix) and was fixed once, centrally, in
`modules/Core/resources/views/components/layouts/app.blade.php`'s own
flex column and `<main>` — every page already inherits the fix, so a
new grid doesn't need to repeat it, but a *nested* flex wrapper you add
around a grid (a sidebar layout inside a page, e.g.) needs the same
`min-w-0` on its own flex items. Verify with a real browser at a narrow
viewport, not just a code read — `document.documentElement.scrollWidth
> document.documentElement.clientWidth` is a false negative until the
page is actually rendered and measured; the failure is invisible in the
markup itself.

## Testing

Structural sticky/scroll behaviour isn't meaningfully testable through
Pest (no CSS layout engine in a feature test) — verify it visually, in
an actual browser, at both a narrow (~380px) and a desktop viewport,
scrolled both directions. See the `run` skill for how to drive a
headless browser for this when there's no interactive session
available.
