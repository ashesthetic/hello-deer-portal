{{--
    Selects every selectable cell in one employee's row. Deliberately
    small/muted — "keep it visually subordinate to the name so the
    frozen column does not become cluttered" (Phase 3 brief).
--}}
@props(['userId'])
{{-- check-conventions-ignore: a client-side select-all-in-row checkbox, state read via Alpine — not a submitted <form> field. --}}
<input
    type="checkbox"
    @click="toggleEmployee({{ $userId }})"
    class="ml-1.5 h-3 w-3 rounded border-gray-300 text-gray-400 focus:ring-gray-900"
    aria-label="Select all this employee's shifts this week"
>
