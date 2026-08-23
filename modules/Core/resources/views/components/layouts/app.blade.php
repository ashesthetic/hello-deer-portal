@props(['title' => null])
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
    @php($navItems = \Modules\Core\Support\Nav::visibleItems(auth()->user()))
    <div class="flex min-h-full">
        {{-- Desktop sidebar --}}
        <aside class="hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0 border-r border-gray-200 bg-white">
            <div class="flex items-center h-16 px-6 font-semibold text-lg text-gray-900">
                {{ config('app.name') }}
            </div>
            <nav class="flex-1 px-3 space-y-1 overflow-y-auto">
                @foreach ($navItems as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs($item['route']) ? 'bg-gray-100 text-gray-900' : 'text-gray-600 hover:bg-gray-50' }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
            @auth
                <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-200 p-3">
                    @csrf
                    <button type="submit" class="w-full min-h-11 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900">
                        Log out
                    </button>
                </form>
            @endauth
        </aside>

        <div class="flex min-h-full flex-1 flex-col md:pl-64">
            {{-- Mobile top bar --}}
            <header class="sticky top-0 z-10 flex h-14 items-center justify-between border-b border-gray-200 bg-white px-4 md:hidden">
                <span class="font-semibold text-gray-900">{{ config('app.name') }}</span>
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="min-h-11 min-w-11 text-sm font-medium text-gray-500">
                            Log out
                        </button>
                    </form>
                @endauth
            </header>

            <main class="flex-1 px-4 py-6 pb-24 md:px-8 md:py-8 md:pb-8">
                {{ $slot }}
            </main>

            {{-- Mobile bottom nav — touch targets are min-h-11 (44px) per Nav item --}}
            @if ($navItems !== [])
                <nav class="fixed inset-x-0 bottom-0 z-10 flex border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden">
                    @foreach ($navItems as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            class="flex min-h-11 flex-1 flex-col items-center justify-center gap-0.5 py-2 text-xs font-medium {{ request()->routeIs($item['route']) ? 'text-gray-900' : 'text-gray-500' }}"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>
    </div>

    <x-toast />
</body>
</html>
