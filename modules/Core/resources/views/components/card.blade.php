@props([])
<div {{ $attributes->merge(['class' => 'rounded-xl border border-gray-200 bg-white p-4 md:p-6']) }}>
    {{ $slot }}
</div>
