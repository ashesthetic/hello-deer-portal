{{--
    Searchable multi-value select: chips for selected values, clear-all,
    keyboard-navigable combobox on desktop, full-height bottom sheet on
    mobile. Built on Alpine only (Alpine.data('formMultiselect', ...), see
    modules/Core/resources/js/form-multiselect.js) — no new JS library.

    $options: [value => label] — same shape as x-form.select.
    $selected: array of already-selected option values (strings), e.g.
    from a model relation's ->pluck('id') — repopulated with old() the
    same way every other field is.

    Submits as one hidden <input type="hidden" name="{name}[]"> per
    selected value — the standard Laravel array-field pattern, so
    old($name, []) and @error($name) both work with no custom unwrapping.
    Per-item validation messages ('name.*' => [...]) are a known gap: only
    a whole-field error ('name' => ['array', ...]) renders, via the
    wrapper's single @error($name) slot.
--}}
@props([
    'label' => null,
    'name',
    'options' => [],
    'selected' => [],
    'required' => false,
    'help' => null,
    'id' => null,
    'placeholder' => 'Search…',
])
@php
    $id ??= $name;
    $selectedValues = array_map('strval', old($name, $selected) ?? []);
    $jsOptions = collect($options)->map(fn ($optionLabel, $optionValue) => ['value' => (string) $optionValue, 'label' => (string) $optionLabel])->values();
    $listboxId = $id.'-listbox';
@endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <div
        x-data="formMultiselect(@js($jsOptions), @js($selectedValues))"
        @keydown.escape="open = false"
        class="relative"
    >
        <template x-for="v in selected" :key="v">
            <input type="hidden" :name="`{{ $name }}[]`" :value="v">
        </template>

        {{-- Chips + trigger --}}
        <button
            type="button"
            role="combobox"
            :aria-expanded="open"
            aria-haspopup="listbox"
            aria-controls="{{ $listboxId }}"
            @click="open ? (open = false) : openPanel()"
            {{ $attributes->merge(['class' => 'flex min-h-11 w-full flex-wrap items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-2 text-left text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900']) }}
        >
            <template x-if="selected.length === 0">
                <span class="text-gray-400">{{ $placeholder }}</span>
            </template>
            <template x-for="v in selected" :key="v">
                <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 py-1 pl-2.5 pr-1 text-sm text-gray-800">
                    <span x-text="labelFor(v)"></span>
                    <span
                        role="button"
                        tabindex="0"
                        aria-label="Remove"
                        @click.stop="remove(v)"
                        @keydown.enter.stop.prevent="remove(v)"
                        class="flex h-5 w-5 items-center justify-center rounded-full text-gray-500 hover:bg-gray-200 hover:text-gray-700"
                    >&times;</span>
                </span>
            </template>
        </button>

        <div class="mt-1" x-show="selected.length > 0" x-cloak>
            <span class="text-xs text-gray-500" x-text="`${selected.length} selected`"></span>
        </div>

        {{-- Mobile: full-height bottom sheet. Desktop: inline dropdown panel. --}}
        <div x-show="open" x-transition style="display: none" class="fixed inset-0 z-50 md:absolute md:inset-auto md:z-20 md:mt-1 md:w-full">
            <div class="fixed inset-0 bg-gray-900/50 md:hidden" @click="open = false"></div>

            <div
                @click.outside="open = false"
                class="fixed inset-x-0 bottom-0 flex max-h-[85vh] flex-col rounded-t-2xl bg-white p-4 shadow-lg md:static md:max-h-80 md:rounded-lg md:border md:border-gray-200 md:p-2 md:shadow-xl"
            >
                <div class="mb-2 flex items-center justify-between md:hidden">
                    <span class="text-base font-semibold text-gray-900">{{ $label ?? 'Select' }}</span>
                    <button type="button" @click="open = false" class="flex min-h-11 min-w-11 items-center justify-center text-gray-400 hover:text-gray-600">&times;</button>
                </div>

                <input
                    type="search"
                    x-ref="search"
                    x-model="query"
                    x-init="$nextTick(() => $refs.search?.focus())"
                    @keydown.arrow-down.prevent="moveActive(1)"
                    @keydown.arrow-up.prevent="moveActive(-1)"
                    @keydown.enter.prevent="selectActive()"
                    placeholder="{{ $placeholder }}"
                    role="searchbox"
                    aria-label="Search options"
                    class="mb-2 block min-h-11 w-full shrink-0 rounded-lg border border-gray-300 px-3 py-2 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                >

                <div class="mb-2 flex shrink-0 items-center gap-3">
                    <button type="button" @click="selectAll()" x-show="selected.length < options.length" x-cloak class="min-h-11 text-sm font-medium text-gray-600 underline hover:text-gray-900">Select all</button>
                    <button type="button" @click="clearAll()" x-show="selected.length > 0" x-cloak class="min-h-11 text-sm font-medium text-gray-600 underline hover:text-gray-900">Deselect all</button>
                </div>

                <ul id="{{ $listboxId }}" role="listbox" aria-multiselectable="true" class="flex-1 overflow-y-auto">
                    <template x-for="(option, index) in filtered" :key="option.value">
                        <li
                            role="option"
                            :aria-selected="isSelected(option.value)"
                            @click="toggle(option.value)"
                            class="flex min-h-11 cursor-pointer items-center justify-between gap-2 rounded-lg px-3 py-2 text-base"
                            :class="index === activeIndex ? 'bg-gray-100' : 'hover:bg-gray-50'"
                        >
                            <span x-text="option.label"></span>
                            <x-heroicon-o-check class="h-5 w-5 text-gray-900" x-show="isSelected(option.value)" x-cloak />
                        </li>
                    </template>
                    <li x-show="filtered.length === 0" x-cloak class="px-3 py-2 text-sm text-gray-500">No matches.</li>
                </ul>
            </div>
        </div>
    </div>
</x-form.partials.field-wrapper>
