@props(['title' => null])
@php
    $navItems = \Modules\Core\Support\MenuRegistry::forUser(auth()->user());

    $bottomItems = $navItems;
    $overflowItems = [];

    if (count($navItems) > 5) {
        $bottomItems = array_slice($navItems, 0, 4);
        $overflowItems = array_slice($navItems, 4);
    }

    $itemHref = static fn (array $item): string => $item['children'] !== []
        ? route('menu.show', ['key' => $item['key']])
        : route($item['route']);
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-gray-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? "{$title} · " . config('app.name') : config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-gray-50 text-gray-900 antialiased">
    <x-deleted-records-banner />
    <div class="flex min-h-full">
        {{-- Desktop sidebar --}}
        <aside class="hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0 border-r border-gray-200 bg-white">
            <div class="flex items-center h-16 px-6 font-semibold text-lg text-gray-900">
                {{ config('app.name') }}
            </div>
            <nav class="flex-1 px-3 space-y-1 overflow-y-auto">
                @foreach ($navItems as $item)
                    @php
                        $active = \Modules\Core\Support\MenuRegistry::isActive($item);
                        $ancestorActive = \Modules\Core\Support\MenuRegistry::isAncestorActive($item);
                        $highlighted = $active || $ancestorActive;
                    @endphp
                    @if ($item['children'] !== [])
                        <div x-data="{ open: {{ $ancestorActive ? 'true' : 'false' }} }">
                            <button
                                type="button"
                                @click="open = !open"
                                class="flex w-full min-h-11 items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ $highlighted ? 'bg-gray-100 text-gray-900' : 'text-gray-600 hover:bg-gray-50' }}"
                            >
                                @if ($item['icon'])
                                    <x-dynamic-component :component="'heroicon-' . ($highlighted ? 's' : 'o') . '-' . $item['icon']" class="h-5 w-5 shrink-0" />
                                @endif
                                <span class="flex-1 text-left">{{ $item['label'] }}</span>
                                <x-heroicon-o-chevron-down class="h-4 w-4 shrink-0 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                            </button>
                            <div x-show="open" x-cloak class="mt-1 ml-4 space-y-1 border-l border-gray-200 pl-3">
                                @foreach ($item['children'] as $child)
                                    <a
                                        href="{{ route($child['route']) }}"
                                        class="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ \Modules\Core\Support\MenuRegistry::isActive($child) ? 'bg-gray-100 text-gray-900' : 'text-gray-600 hover:bg-gray-50' }}"
                                    >
                                        {{ $child['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <a
                            href="{{ route($item['route']) }}"
                            class="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ $active ? 'bg-gray-100 text-gray-900' : 'text-gray-600 hover:bg-gray-50' }}"
                        >
                            @if ($item['icon'])
                                <x-dynamic-component :component="'heroicon-' . ($active ? 's' : 'o') . '-' . $item['icon']" class="h-5 w-5 shrink-0" />
                            @endif
                            {{ $item['label'] }}
                        </a>
                    @endif
                @endforeach
            </nav>
            @auth
                <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-200 p-3">
                    @csrf
                    <x-button type="submit" variant="link" class="block w-full min-h-11 rounded-lg px-3 py-2.5 text-left hover:bg-gray-50 hover:text-gray-900">
                        Log out
                    </x-button>
                </form>
            @endauth
        </aside>

        {{--
            min-w-0 on both this flex item and <main> below: a flex item's
            default min-width is "auto", not 0 — meaning it refuses to
            shrink narrower than its own content's intrinsic width. A wide
            descendant (a table too wide for the viewport, e.g. the
            Employee schedule editor's frozen-column grid) would otherwise
            force this whole column — and with it, the page itself —
            wider than the viewport instead of scrolling inside its own
            overflow-x-auto container. See .claude/rules/tables.md.
        --}}
        <div class="flex min-h-full min-w-0 flex-1 flex-col md:pl-64">
            {{-- Mobile top bar --}}
            <header class="sticky top-0 z-10 flex h-14 items-center justify-between border-b border-gray-200 bg-white px-4 md:hidden">
                <span class="font-semibold text-gray-900">{{ config('app.name') }}</span>
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button type="submit" variant="link" class="inline-flex min-h-11 min-w-11 items-center justify-center text-gray-500">
                            Log out
                        </x-button>
                    </form>
                @endauth
            </header>

            <main class="min-w-0 flex-1 px-4 py-6 pb-24 md:px-8 md:py-8 md:pb-8">
                <x-breadcrumbs />
                {{ $slot }}
            </main>

            {{-- Mobile bottom nav — touch targets are min-h-11 (44px) per item --}}
            @if ($bottomItems !== [])
                <nav class="fixed inset-x-0 bottom-0 z-10 flex border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden">
                    @foreach ($bottomItems as $item)
                        @php
                            $highlighted = \Modules\Core\Support\MenuRegistry::isActive($item) || \Modules\Core\Support\MenuRegistry::isAncestorActive($item);
                        @endphp
                        <a
                            href="{{ $itemHref($item) }}"
                            class="flex min-h-11 flex-1 flex-col items-center justify-center gap-0.5 py-2 text-xs font-medium {{ $highlighted ? 'text-gray-900' : 'text-gray-500' }}"
                        >
                            @if ($item['icon'])
                                <x-dynamic-component :component="'heroicon-' . ($highlighted ? 's' : 'o') . '-' . $item['icon']" class="h-5 w-5" />
                            @endif
                            {{ $item['label'] }}
                        </a>
                    @endforeach

                    @if ($overflowItems !== [])
                        <button
                            type="button"
                            x-data
                            @click="$dispatch('open-modal', 'more-nav')"
                            class="flex min-h-11 flex-1 flex-col items-center justify-center gap-0.5 py-2 text-xs font-medium text-gray-500"
                        >
                            <x-heroicon-o-ellipsis-horizontal class="h-5 w-5" />
                            More
                        </button>
                    @endif
                </nav>
            @endif

            @if ($overflowItems !== [])
                <x-modal name="more-nav" title="More">
                    <div class="space-y-1">
                        @foreach ($overflowItems as $item)
                            <a
                                href="{{ $itemHref($item) }}"
                                @click="$dispatch('close-modal')"
                                class="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            >
                                @if ($item['icon'])
                                    <x-dynamic-component :component="'heroicon-o-' . $item['icon']" class="h-5 w-5 shrink-0 text-gray-400" />
                                @endif
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                </x-modal>
            @endif
        </div>
    </div>

    <x-toast />
</body>
</html>
