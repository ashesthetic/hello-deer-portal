{{--
    variant="link" is the one exception to the standard button box model —
    it supplies no display/sizing/padding utilities at all (not even
    "inline"), just text color + the shared text/transition/disabled
    treatment, so the caller's own class attribute fully controls layout:
    a compact inline row-action next to plain-text "View"/"Edit" anchors
    (<x-button variant="link" class="text-red-600 hover:text-red-700">),
    or a full-width/icon-sized nav-chrome button that still needs its own
    min-h-11 (<x-button variant="link" class="block w-full min-h-11 ...">)
    — either way this is the button variant to reach for before adding a
    fifth bespoke inline class string of your own.
--}}
@props(['variant' => 'primary', 'type' => 'button', 'href' => null])
@php
    $variants = [
        'primary' => 'bg-gray-900 text-white hover:bg-gray-800',
        'secondary' => 'bg-white text-gray-900 border border-gray-300 hover:bg-gray-50',
        'danger' => 'bg-red-600 text-white hover:bg-red-500',
        'link' => 'text-gray-600 hover:text-gray-900',
    ];
    $variantClass = $variants[$variant] ?? $variants['primary'];
    $classes = $variant === 'link'
        ? "text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-50 {$variantClass}"
        : "inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-lg px-4 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-50 {$variantClass}";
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
