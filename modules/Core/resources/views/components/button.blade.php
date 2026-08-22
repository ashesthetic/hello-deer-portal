@props(['variant' => 'primary', 'type' => 'button', 'href' => null])
@php
    $variants = [
        'primary' => 'bg-gray-900 text-white hover:bg-gray-800',
        'secondary' => 'bg-white text-gray-900 border border-gray-300 hover:bg-gray-50',
        'danger' => 'bg-red-600 text-white hover:bg-red-500',
    ];
    $variantClass = $variants[$variant] ?? $variants['primary'];
    $classes = "inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-lg px-4 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-50 {$variantClass}";
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
