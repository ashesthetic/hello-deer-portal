{{--
    searchable: pass true/false to force it; leave null to auto-enable
    once $options exceeds $searchThreshold (default 8). The search box is
    a lightweight filter over the native <select>'s own <option>s (toggles
    the `hidden` attribute) — the <select> itself stays a real, fully
    accessible native control throughout, never replaced by a custom
    listbox. For a genuinely large option set with chip/multi-value needs,
    use x-form.multiselect instead.
--}}
@props([
    'label' => null,
    'name',
    'options' => [],
    'placeholder' => null,
    'required' => false,
    'help' => null,
    'id' => null,
    'searchable' => null,
    'searchThreshold' => 8,
])
@php
    $id ??= $name;
    $selected = old($name, $attributes->get('value'));
    $isSearchable = $searchable ?? (count($options) > $searchThreshold);
@endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <div @if ($isSearchable) x-data="{ query: '' }" @endif>
        @if ($isSearchable)
            <input
                type="search"
                x-model="query"
                placeholder="Search…"
                aria-label="Search {{ $label ?? 'options' }}"
                class="mb-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
            >
        @endif
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            {{ $attributes->except('value')->merge(['class' => 'block min-h-11 w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500']) }}
        >
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $optionValue => $optionLabel)
                {{-- query !== '', not bare `query` truthiness — see
                     x-form.employee-picker's matching comment: Alpine's
                     boolean-attribute bindings only treat a strict
                     false/null/undefined as "off", and `query &&
                     !match` evaluates to '' (not false) when the
                     search box is empty, which Alpine reads as truthy
                     and hides every real option by default. --}}
                <option value="{{ $optionValue }}" @selected((string) $selected === (string) $optionValue) @if ($isSearchable) x-bind:hidden="query !== '' && ! {{ Illuminate\Support\Js::from((string) $optionLabel) }}.toLowerCase().includes(query.toLowerCase())" @endif>{{ $optionLabel }}</option>
            @endforeach
            {{ $slot }}
        </select>
    </div>
</x-form.partials.field-wrapper>
