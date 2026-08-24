@props(['title', 'open' => false])
<div x-data="{ open: {{ $open ? 'true' : 'false' }} }" {{ $attributes->class(['mt-4' => true]) }}>
    <button
        type="button"
        @click="open = !open"
        :aria-expanded="open"
        class="flex min-h-11 w-full items-center justify-between rounded-t-xl border border-gray-200 bg-white px-4 py-3 text-left"
        :class="open ? '' : 'rounded-b-xl'"
    >
        <h2 class="text-base font-semibold text-gray-900">{{ $title }}</h2>
        <x-heroicon-o-chevron-down class="h-5 w-5 shrink-0 text-gray-400 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
    </button>
    <div x-show="open" x-collapse class="rounded-b-xl border border-t-0 border-gray-200 bg-white px-4 py-4" x-cloak>
        {{ $slot }}
    </div>
</div>
