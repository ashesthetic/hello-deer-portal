@props(['label' => null, 'name'])
@php $value = old($name, $attributes->get('value')); @endphp
<div>
    @if ($label)
        <label for="{{ $name }}" class="mb-1 block text-sm font-medium text-gray-700">{{ $label }}</label>
    @endif
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-base text-gray-400">$</span>
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="text"
            inputmode="decimal"
            autocomplete="off"
            {{ $attributes->except('value')->merge(['class' => 'block min-h-11 w-full rounded-lg border border-gray-300 py-2 pl-7 pr-3 text-right text-base tabular-nums focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900']) }}
            value="{{ $value }}"
        >
    </div>
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
