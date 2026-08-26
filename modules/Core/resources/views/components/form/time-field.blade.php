{{--
    A combobox, not a plain select: offers generated presets from
    slot-starts to slot-ends every slot-interval minutes, AND accepts a
    typed value outside that range — any valid time of day is accepted,
    the preset list is a convenience, never a validity constraint (see
    .claude/rules/forms.md). Lenient parsing on blur/change tidies the
    display text ("935" -> "9:35am") for recognized shapes; anything
    else is left exactly as typed for the server's own validation to
    reject as a field error, never silently coerced to a zero time.

    The chevron icon is purely visual (a plain text input isn't an
    obvious "click for options" affordance the way a native <select>'s
    own arrow is) — the real interactive surface is the whole input.
    Focusing a field that already has a value selects its text (so
    typing replaces it outright) and shows the FULL preset list, not
    just presets matching the current value — filtering only starts
    once the text actually changes from what it was at focus time; see
    time-field.js's own filtered()/focus() for why a naive
    filter-by-current-value made clicking a filled field look broken
    (a dropdown with only its own value in it).

    slot-starts/slot-ends/slot-interval are props, not read from
    config('schedule.*') directly — this component is Core-hosted and
    generic; Modules\Employee's own views pass those three from
    config('schedule.*') explicitly, the same way every other generic
    x-form.* field takes its constraints as props rather than reaching
    into a specific module's config.
--}}
@props([
    'label' => null,
    'name',
    'required' => false,
    'help' => null,
    'id' => null,
    'value' => null,
    'slotStarts' => '05:30',
    'slotEnds' => '23:45',
    'slotInterval' => 15,
])
@php
    $id ??= $name;
    $currentValue = old($name, $value);

    $presets = collect();
    $cursor = \Carbon\CarbonImmutable::createFromFormat('H:i', $slotStarts);
    $end = \Carbon\CarbonImmutable::createFromFormat('H:i', $slotEnds);

    while ($cursor->lessThanOrEqualTo($end)) {
        $presets->push($cursor->format('g:ia'));
        $cursor = $cursor->addMinutes($slotInterval);
    }
@endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <div x-data="timeField(@js($currentValue), @js($presets))" @click.outside="open = false" class="relative">
        <input
            type="text"
            id="{{ $id }}"
            name="{{ $name }}"
            x-model="raw"
            @focus="focus(); $el.select()"
            @input="open = true"
            @change="normalize()"
            @keydown.escape="open = false"
            inputmode="numeric"
            autocomplete="off"
            role="combobox"
            :aria-expanded="open"
            aria-autocomplete="list"
            aria-controls="{{ $id }}-listbox"
            {{ $attributes->except('value')->merge(['class' => 'block min-h-11 w-full rounded-lg border border-gray-300 py-2 pl-3 pr-9 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500']) }}
        >
        {{-- Decorative only (pointer-events-none) — a plain-looking
             text input isn't an obvious "click for options" affordance
             on its own the way a native <select>'s own chevron is. --}}
        <x-heroicon-o-chevron-down class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
        <ul
            id="{{ $id }}-listbox"
            x-show="open && filtered.length > 0"
            x-transition
            style="display: none"
            role="listbox"
            class="absolute z-20 mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white py-1 shadow-lg"
        >
            <template x-for="preset in filtered" :key="preset">
                <li
                    role="option"
                    @click="select(preset)"
                    class="flex min-h-11 cursor-pointer items-center px-3 py-2 text-base hover:bg-gray-50"
                    x-text="preset"
                ></li>
            </template>
        </ul>
    </div>
</x-form.partials.field-wrapper>
