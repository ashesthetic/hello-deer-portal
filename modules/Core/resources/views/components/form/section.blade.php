{{--
    Two roles in one component, not two:
      - collapsible (default, unchanged from before) — a top-level form
        section the user can fold away.
      - :collapsible="false" — a plain titled wrapper with no toggle at
        all (no button, no chevron), for a section that's always open.
        This is what Daily Data's "x-field-group" (Phase 3 brief) turned
        out to be: every non-collapsible field-group need is exactly
        x-form.section with the toggle switched off, so no separate
        component was built for it — see docs/modules/daily-data.md.
    The optional `summary` slot (a live subtotal, a count, ...) renders
    next to the chevron in collapsible mode only — this is also what the
    brief's "x-accordion-panel" turned out to be: an accordion is just
    several x-form.section panels in a row, each independently
    collapsible with its own :open state, so no separate x-accordion/
    x-accordion-panel pair exists either. Keyboard accessibility is free
    from using a real <button> — Enter/Space toggle it, Tab reaches it,
    no extra wiring needed.
--}}
@props(['title', 'open' => false, 'collapsible' => true])
@if ($collapsible)
    <div x-data="{ open: {{ $open ? 'true' : 'false' }} }" {{ $attributes->class(['mt-4' => true]) }}>
        <button
            type="button"
            @click="open = !open"
            :aria-expanded="open"
            class="flex min-h-11 w-full items-center justify-between gap-3 rounded-t-xl border border-gray-200 bg-white px-4 py-3 text-left"
            :class="open ? '' : 'rounded-b-xl'"
        >
            <h2 class="min-w-0 truncate text-base font-semibold text-gray-900">{{ $title }}</h2>
            <span class="flex shrink-0 items-center gap-3">
                @isset($summary)
                    <span class="text-sm tabular-nums text-gray-500">{{ $summary }}</span>
                @endisset
                <x-heroicon-o-chevron-down class="h-5 w-5 shrink-0 text-gray-400 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
            </span>
        </button>
        <div x-show="open" x-collapse class="rounded-b-xl border border-t-0 border-gray-200 bg-white px-4 py-4" x-cloak>
            {{ $slot }}
        </div>
    </div>
@else
    <div {{ $attributes->class(['mt-4 rounded-xl border border-gray-200 bg-white px-4 py-4' => true]) }}>
        <h2 class="mb-4 text-base font-semibold text-gray-900">{{ $title }}</h2>
        {{ $slot }}
    </div>
@endif
