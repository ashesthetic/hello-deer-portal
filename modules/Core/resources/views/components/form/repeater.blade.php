{{--
    Add/remove-row list for an array of plain scalar values — see
    modules/Core/resources/js/repeater.js for the Alpine state and why
    rows aren't individually Blade-rendered (no per-row @error binding;
    every {name}/{name}.* error renders as one list below the rows
    instead). old($name, $initial) reseeds the whole array on a
    validation failure, count included.

    Text is the only row type built today (shift numbers). A future
    row type (e.g. a money-shaped safedrop amount) is meant to be a
    small addition here — a `type` prop switching which markup the
    x-for template renders — not a new component; not built now because
    nothing needs it yet.
--}}
@props(['name', 'label' => null, 'initial' => [], 'min' => 1, 'addLabel' => 'Add row'])
@php
    $rows = old($name, $initial);
    $rows = is_array($rows) ? array_values($rows) : [];
@endphp
<div x-data="repeater(@js($rows), { min: {{ (int) $min }}, name: @js($name) })" {{ $attributes->class(['space-y-2']) }}>
    @if ($label)
        <div class="mb-1 block text-sm font-medium text-gray-700">{{ $label }}</div>
    @endif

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
</div>
