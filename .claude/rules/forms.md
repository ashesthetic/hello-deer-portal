---
paths: "**/*.blade.php"
---

# Form component conventions

Every form field in this app goes through
`modules/Core/resources/views/components/form/` — no module writes a
raw `<input>`, `<select>`, `<textarea>`, or submit `<button>` again.
Each `x-form.*` component handles, without the caller doing anything:
label, required marker, help text, the validation-bag error message,
`old()` repopulation, `name`/`id` wiring, disabled/readonly styling,
and a mobile-first ≥44px touch target. A live gallery of every
component in every state is at `/dev/components` (local environment
only).

`scripts/check-conventions.sh` (`composer check` runs it) bans a raw
`<input`, `<select`, `<textarea>`, or `<button type="submit"` anywhere
under `modules/*/resources/views` or `resources/views` **except**
inside `modules/Core/resources/views/components/form/` itself (where
the components' own internals legitimately contain that markup). A
genuine exception gets a reasoned comment, not a broader carve-out:

```blade
{{-- check-conventions-ignore: third-party widget markup, not a form field --}}
<input type="range" ...>
```

## Components

| Component | Example |
|---|---|
| `x-form.input` | `<x-form.input label="Full legal name" name="full_legal_name" required />` |
| `x-form.textarea` | `<x-form.textarea label="Description" name="description" :value="old('description', $team?->description)" />` |
| `x-form.select` | `<x-form.select label="Role" name="role" :options="collect($roles)->mapWithKeys(fn ($r) => [$r->value => $r->label()])" placeholder="Select…" />` |
| `x-form.multiselect` | `<x-form.multiselect label="Departments" name="department_ids" :options="$departments" :selected="$section->departments->pluck('id')" />` |
| `x-form.date` | `<x-form.date label="Hire date" name="hire_date" :value="\Modules\Core\Support\AppDate::forDateInput($subject?->hire_date)" required />` |
| `x-form.money` | `<x-form.money label="Hourly wage" name="hourly_wage" :value="$confidential?->hourly_wage_cents?->toDecimalString()" required />` |
| `x-form.percentage` | `<x-form.percentage label="Profit percentage" name="profit_percentage" :value="$section?->profit_percentage_basis_points?->toPercentString()" required />` |
| `x-form.file` | `<x-form.file label="Photo" name="photo" variant="avatar" accept="image/*" capture="environment" :existing-url="$subject?->photo_path ? route('users.photo', $subject) : null" />` |
| `x-form.checkbox` | `<x-form.checkbox label="Remember me" name="remember" :with-hidden-false="false" />` |
| `x-form.radio` | `<x-form.radio label="Choice" name="choice" :options="['a' => 'Option A', 'b' => 'Option B']" selected="a" />` |
| `x-form.toggle` | `<x-form.toggle label="Active" name="is_active" :checked="$team?->is_active ?? true" />` |
| `x-form.section` | `<x-form.section title="Identity" :open="true">...</x-form.section>` |
| `x-form.actions` | `<x-form.actions cancel-href="{{ route('users.index') }}" />` |

## Notes

- `x-form.select`'s `options` prop is `[value => label]`, same shape as
  `x-form.multiselect`'s. A leading placeholder option
  (`placeholder="Select…"`) is a prop, not slot content — the
  `{{ $slot }}` after the options loop is reserved for appending
  options dynamically (see `address-fields.blade.php`'s
  province/country pair), so a placeholder passed via slot would render
  in the wrong position.
- `x-form.select` auto-enables an inline search box once its options
  exceed 8 (override with `:searchable="true|false"`); it stays a real
  native `<select>` throughout, never a custom listbox. For a large
  option set that also needs multiple values and chips, use
  `x-form.multiselect` instead — it's Alpine-only, no new JS
  dependency.
- `x-form.money`'s `value` is always a plain decimal string
  (`Money::toDecimalString()`, never `Money::format()`) — see
  `docs/adr/0003-money-and-audit-trail.md` and non-negotiable #3 in
  `CLAUDE.md`.
- `x-form.percentage`'s `value` is the same kind of plain decimal string
  (`Percentage::toPercentString()`, never `Percentage::format()`), the
  one deliberate difference from `x-form.money` being that a leading
  `-` is a normal value here, not an error — see
  `Modules\Core\ValueObjects\Percentage`.
- `x-form.money` and `x-form.percentage` both use calculator/POS-style
  "shift" entry, not free text: digits type in from the right and push
  existing digits left through a fixed decimal point, so nobody ever
  types a literal `.` (type "4" → `0.04`, then "5" → `0.45`, then "9" →
  `9.45`); `-` toggles sign on `x-form.percentage` only. Typing into an
  already-filled field (editing an existing record) continues shifting
  its existing digits rather than clearing on the first keystroke —
  `Escape` clears it explicitly. This lives in
  `modules/Core/resources/js/decimal-input.js`
  (`Alpine.data('decimalInput', ...)`) plus the shared
  `x-form.partials.decimal-field` partial both components delegate to —
  a future scaled-decimal field (e.g. `FuelVolume`/`FuelPrice`, 3
  decimals) reuses that same partial with its own `scale`/
  `allow-negative` rather than hand-rolling input handling again. It
  intercepts the `beforeinput` event (not `keydown`) specifically
  because Android/Gboard-style mobile IMEs often report
  `event.key === 'Unidentified'` on keydown — `beforeinput` stays
  reliable under IME composition and folds paste in as an ordinary
  insert, which matters given this app's mobile-first, phone-at-the-
  counter primary use case.
- `x-form.multiselect` renders "Select all" / "Deselect all" inside
  the open panel, above the option list — not next to the trigger,
  since the trigger's own summary row sits behind the full-screen
  mobile bottom sheet once it's open and would be unreachable there.
  "Select all" selects every option regardless of the current search
  filter, not just the visible/filtered ones; each button hides itself
  once it would be a no-op (all selected / none selected).
- `x-form.date`'s `value` must already be a `Y-m-d` string —
  `Modules\Core\Support\AppDate::forDateInput($carbonOrNull)` is the
  sanctioned way to get one from a date-cast model attribute. Never
  `AppDate::parse()` here — that goes the other direction (submit-time
  normalization in a form request), not view-time pre-fill.
- Every field component accepts an `id` prop (defaults to `name`) —
  override it when the same field name repeats on one page (e.g. a
  per-row delete-confirmation modal's reason field), so `id`s stay
  unique even though `name`s intentionally collide.
