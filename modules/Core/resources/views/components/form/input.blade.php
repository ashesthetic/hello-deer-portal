@props(['label' => null, 'name', 'type' => 'text', 'inputmode' => null, 'required' => false, 'help' => null, 'id' => null])
@php
    $id ??= $name;
    $value = old($name, $attributes->get('value'));
@endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($inputmode) inputmode="{{ $inputmode }}" @endif
        {{ $attributes->except('value')->merge(['class' => 'block min-h-11 w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 read-only:bg-gray-50']) }}
        value="{{ $value }}"
    >
</x-form.partials.field-wrapper>
