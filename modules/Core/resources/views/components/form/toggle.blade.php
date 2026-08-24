{{--
    Visually a pill switch; submits as a plain HTML checkbox underneath
    (with the standard hidden-0 fallback) so no custom serialization is
    needed server-side — x-model-free, the switch just flips the real
    checkbox's .checked and lets the browser do the rest.
--}}
@props(['label' => null, 'name', 'checked' => null, 'help' => null, 'id' => null])
@php
    $id ??= $name;
    $isChecked = old($name, $checked) ? true : false;
@endphp
<div x-data="{ on: {{ $isChecked ? 'true' : 'false' }} }">
    <input type="hidden" name="{{ $name }}" value="0">
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="checkbox"
        value="1"
        class="hidden"
        x-model="on"
        @checked($isChecked)
    >
    <label for="{{ $id }}" class="flex min-h-11 w-fit cursor-pointer items-center gap-3 text-sm text-gray-700">
        <button
            type="button"
            role="switch"
            :aria-checked="on"
            @click="on = !on"
            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
            :class="on ? 'bg-gray-900' : 'bg-gray-300'"
        >
            <span class="inline-block h-5 w-5 transform rounded-full bg-white transition" :class="on ? 'translate-x-5' : 'translate-x-1'"></span>
        </button>
        {{ $label }}
    </label>
    @if ($help)
        <p class="mt-1 text-xs text-gray-500">{{ $help }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
