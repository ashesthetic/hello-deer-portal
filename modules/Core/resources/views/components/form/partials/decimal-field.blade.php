{{--
    Shared calculator/POS-style "shift" entry for every scaled-decimal
    field — x-form.money and x-form.percentage today, a future
    x-form.fuel-volume/x-form.fuel-price (3 decimals) later. See
    modules/Core/resources/js/decimal-input.js for the Alpine state this
    wires up: digits type in from the right and shift left through a
    fixed decimal point, no `.` keystroke needed.

    `value` is the plain decimal string the caller's own component
    already resolved via old()/$attributes (never re-resolved here).
--}}
@props(['name', 'id', 'value' => null, 'scale' => 2, 'allowNegative' => false, 'prefix' => null, 'suffix' => null])
<div x-data="decimalInput(@js($value), { scale: {{ (int) $scale }}, allowNegative: {{ $allowNegative ? 'true' : 'false' }} })" class="relative">
    @if ($prefix)
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-base text-gray-400">{{ $prefix }}</span>
    @endif
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="text"
        inputmode="decimal"
        autocomplete="off"
        :value="display"
        @beforeinput="handleBeforeInput($event)"
        @keydown="handleKeydown($event)"
        {{ $attributes->except('value')->merge(['class' => 'block min-h-11 w-full rounded-lg border border-gray-300 py-2 text-right text-base tabular-nums focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 read-only:bg-gray-50 '.($prefix ? 'pl-7' : 'pl-3').' '.($suffix ? 'pr-7' : 'pr-3')]) }}
    >
    @if ($suffix)
        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-base text-gray-400">{{ $suffix }}</span>
    @endif
</div>
