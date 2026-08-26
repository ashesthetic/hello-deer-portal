{{--
    A searchable employee select, fed by Modules\Users\Contracts\
    ActiveEmployeeReader — $options is the pickable set ([id => name],
    active employees only). $current is the one already-assigned
    employee this particular field must keep showing even if they've
    since been deactivated (the brief's own deactivated-employee rule:
    an existing shift never silently drops its employee) — when given
    and not already in $options, it's appended with an "(inactive)"
    badge so it stays selectable/visible without pretending they're
    still on the active roster.
--}}
@props([
    'label' => null,
    'name',
    'options' => [],
    'value' => null,
    'current' => null,
    'required' => false,
    'help' => null,
    'id' => null,
])
@php
    $id ??= $name;
    $selected = old($name, $value);
    $allOptions = $options;
    $inactiveIds = [];

    if ($current !== null && ! array_key_exists($current['id'], $allOptions)) {
        $allOptions[$current['id']] = $current['name'];
        $inactiveIds[] = (string) $current['id'];
    }
@endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <div x-data="{ query: '' }">
        <input
            type="search"
            x-model="query"
            placeholder="Search employees…"
            aria-label="Search employees"
            class="mb-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
        >
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            {{ $attributes->except('value')->merge(['class' => 'block min-h-11 w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500']) }}
        >
            <option value="">Select an employee…</option>
            @foreach ($allOptions as $optionValue => $optionLabel)
                @php $displayLabel = in_array((string) $optionValue, $inactiveIds, true) ? "{$optionLabel} (inactive)" : $optionLabel; @endphp
                <option
                    value="{{ $optionValue }}"
                    @selected((string) $selected === (string) $optionValue)
                    {{-- query !== '', not the bare `query` truthiness
                         check the earlier version used — Alpine's
                         boolean-attribute bindings (hidden included)
                         only treat a strict false/null/undefined as
                         "off"; `query && !match` evaluates to the
                         empty string '' (not boolean false) when the
                         search box is empty, which Alpine then reads
                         as truthy and hides every real option by
                         default, in every browser, until you type. --}}
                    x-bind:hidden="query !== '' && ! {{ Illuminate\Support\Js::from((string) $displayLabel) }}.toLowerCase().includes(query.toLowerCase())"
                >{{ $displayLabel }}</option>
            @endforeach
        </select>
    </div>
</x-form.partials.field-wrapper>
