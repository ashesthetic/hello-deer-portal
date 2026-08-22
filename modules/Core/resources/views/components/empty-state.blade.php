@props([])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-gray-300 px-6 py-12 text-center']) }}>
    <p class="text-sm text-gray-500">{{ $slot }}</p>
</div>
