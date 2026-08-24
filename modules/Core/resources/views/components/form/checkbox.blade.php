@props(['label' => null, 'name', 'value' => '1', 'checked' => null, 'help' => null, 'id' => null, 'withHiddenFalse' => true])
@php
    $id ??= $name;
    $isChecked = old($name, $checked) ? true : false;
@endphp
<div>
    <label for="{{ $id }}" class="flex min-h-11 items-center gap-2 text-sm text-gray-700">
        @if ($withHiddenFalse)
            <input type="hidden" name="{{ $name }}" value="0">
        @endif
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="checkbox"
            value="{{ $value }}"
            @checked($isChecked)
            {{ $attributes->merge(['class' => 'h-5 w-5 rounded border-gray-300 text-gray-900 focus:ring-gray-900 disabled:cursor-not-allowed disabled:opacity-50']) }}
        >
        {{ $label }}
    </label>
    @if ($help)
        <p class="mt-1 text-xs text-gray-500">{{ $help }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
