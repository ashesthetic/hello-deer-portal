{{--
    Add/remove-row list — a flat array of plain scalar values by default
    (shift numbers), or a list of small objects when `fields` is given
    (FuelVolume's Added Fuel delivery tickets: ticket_number + volume_ml
    per row) — this is the "future itemized row" extension this
    component's own docblock long anticipated, generalized to more than
    one field per row. See modules/Core/resources/js/repeater.js for the
    Alpine state; no per-row @error binding either way — every
    {name}/{name}.* (and, for object rows, {name}.*.{field}) error
    renders as one list below the rows instead.

    Object rows are plain right-aligned decimal text inputs, not the
    calculator/POS "shift" digit-entry x-form.money/x-form.quantity use —
    a repeater row is rendered through Alpine's own `x-for` template
    (client-side, for a row the user might add after page load), not
    Blade, so it can't instantiate a Blade component's own `x-data`
    scope the way a fixed field can. A delivery ticket is typed rarely
    (only on a delivery day), unlike the three per-shift grade panels
    this trade-off would be worth avoiding for — the same reduced-
    fidelity trade-off this component's shift-number row already made.

    old($name, $initial) reseeds the whole array on a validation failure
    (count included) — object rows include each row's own `id` (blank
    for a new row, an existing delivery's id when editing), which
    FuelVolumeEntryService::replaceDeliveries() reads to decide update
    vs. create, but which is never itself a visible field.
--}}
@props(['name', 'label' => null, 'initial' => [], 'min' => 1, 'addLabel' => 'Add row', 'fields' => null])
@php
    $isObjectRows = is_array($fields);
    $fieldNames = $isObjectRows ? collect($fields)->pluck('name')->all() : null;
    $rows = old($name, $initial);
    $rows = is_array($rows) ? array_values($rows) : [];
@endphp
<div
    x-data="repeater(@js($rows), { min: {{ (int) $min }}, name: @js($name), fields: @js($fieldNames) })"
    {{ $attributes->class(['space-y-2']) }}
>
    @if ($label)
        <div class="mb-1 block text-sm font-medium text-gray-700">{{ $label }}</div>
    @endif

    @if ($isObjectRows)
        <template x-for="(row, index) in rows" :key="index">
            <div class="flex flex-wrap items-end gap-2 rounded-lg border border-gray-200 p-3">
                <input type="hidden" :name="`{{ $name }}[${index}][id]`" x-model="row.id">
                @foreach ($fields as $field)
                    <div class="min-w-28 flex-1">
                        <label class="mb-1 block text-xs font-medium text-gray-500">{{ $field['label'] }}</label>
                        <input
                            type="text"
                            @if (($field['type'] ?? 'text') === 'decimal') inputmode="decimal" @endif
                            x-model="row.{{ $field['name'] }}"
                            :name="`{{ $name }}[${index}][{{ $field['name'] }}]`"
                            class="block min-h-11 w-full rounded-lg border border-gray-300 px-3 py-2 text-base {{ ($field['type'] ?? 'text') === 'decimal' ? 'text-right tabular-nums' : '' }} focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                        >
                    </div>
                @endforeach
                <button
                    type="button"
                    x-show="rows.length > min"
                    @click="remove(index)"
                    class="flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-lg text-gray-400 hover:text-red-600"
                    aria-label="Remove row"
                >
                    <x-heroicon-o-x-mark class="h-5 w-5" />
                </button>
            </div>
        </template>
    @else
        <template x-for="(row, index) in rows" :key="index">
            <div class="flex items-center gap-2">
                <input
                    type="text"
                    x-model="rows[index]"
                    :name="`{{ $name }}[${index}]`"
                    class="block min-h-11 w-full flex-1 rounded-lg border border-gray-300 px-3 py-2 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                >
                <button
                    type="button"
                    x-show="rows.length > min"
                    @click="remove(index)"
                    class="flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-lg text-gray-400 hover:text-red-600"
                    aria-label="Remove row"
                >
                    <x-heroicon-o-x-mark class="h-5 w-5" />
                </button>
            </div>
        </template>
    @endif

    <button
        type="button"
        @click="add()"
        class="inline-flex min-h-11 items-center gap-1 rounded-lg border border-dashed border-gray-300 px-3 text-sm font-medium text-gray-600 hover:border-gray-400 hover:text-gray-900"
    >
        <x-heroicon-o-plus class="h-4 w-4" />
        {{ $addLabel }}
    </button>

    @if ($errors->has($name) || $errors->has("{$name}.*"))
        <ul class="mt-1 space-y-0.5 text-sm text-red-600">
            @foreach ($errors->get($name) as $messages)
                @foreach ((array) $messages as $message)
                    <li>{{ $message }}</li>
                @endforeach
            @endforeach
            @foreach ($errors->get("{$name}.*") as $messages)
                @foreach ((array) $messages as $message)
                    <li>{{ $message }}</li>
                @endforeach
            @endforeach
        </ul>
    @endif

    @if ($isObjectRows)
        @foreach ($fieldNames as $fieldName)
            @if ($errors->has("{$name}.*.{$fieldName}"))
                <ul class="mt-1 space-y-0.5 text-sm text-red-600">
                    @foreach ($errors->get("{$name}.*.{$fieldName}") as $messages)
                        @foreach ((array) $messages as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    @endforeach
                </ul>
            @endif
        @endforeach
    @endif
</div>
