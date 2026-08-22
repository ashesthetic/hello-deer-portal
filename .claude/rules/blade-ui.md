---
paths: "**/*.blade.php"
---

# Blade / UI conventions

- Mobile-first. Design and build for a phone at the counter first, desktop
  second. Every interactive element (buttons, links styled as buttons,
  nav items) needs `min-h-11` (and `min-w-11` if it's icon-only) — a
  44px touch target, not smaller.
- Numeric inputs use the right `inputmode`: `inputmode="decimal"` for
  money/fractional quantities (use `<x-money-input>`, which already sets
  this), `inputmode="numeric"` for whole-number counts. Never a bare
  `type="text"` for a number a cashier will type on a phone.
- Use the shared components before writing new markup: `<x-card>`,
  `<x-input>`, `<x-money-input>`, `<x-select>`, `<x-button>`, `<x-table>`,
  `<x-modal>`, `<x-empty-state>`, `<x-page-header>`, `<x-toast>`,
  `<x-datetime>` (in `modules/Core/resources/views/components/`). They're
  used bare, no namespace prefix. A new one goes in Core, not in a
  business module — if two modules would both want it, it belongs in
  Core from the start.
- Page shells are `<x-layouts.app>` (authenticated pages — sidebar on
  desktop, bottom nav on mobile) and `<x-layouts.guest>` (login and error
  pages — centered card, no nav chrome). Every page passes a `title` prop.
- A module contributes to the nav via its service provider's `$navItems`
  property, never by editing Core's layout directly — see
  `Modules\Core\Support\Nav`.
- `<x-table>` takes `:columns`, `:rows`, and an optional `:actions`
  closure; it renders a real `<table>` on desktop and stacked `<x-card>`s
  on mobile automatically. Don't hand-roll a second table pattern.
- A stored timestamp is UTC — render it with `<x-datetime :value="$record->created_at" />`
  (or a Carbon macro like `$record->created_at->dateMedium()`), never
  `{{ $record->created_at }}` directly, and never call `->setTimezone()`
  or `->format()` ad hoc in a view. `@localTime(...)` still works as a
  legacy alias but `<x-datetime>` is the documented path — see
  `.claude/rules/datetime.md`.
- Flash a session message (`->with('success', '...')` /
  `->with('error', '...')`) for toast feedback — `<x-toast>` (already in
  both layouts) picks it up automatically. Don't build a second
  notification mechanism.
- Validation errors: use `@error($field)` / `old($field)` (the shared
  input components already wire both in) — don't duplicate that logic
  inline.
