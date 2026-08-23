<x-layouts.app :title="$item['label']">
    <x-page-header :title="$item['label']" />

    <div class="space-y-3">
        @foreach ($item['children'] as $child)
            <a
                href="{{ route($child['route']) }}"
                class="flex min-h-11 items-center gap-3 rounded-xl border border-gray-200 bg-white p-4 text-sm font-medium text-gray-900 hover:bg-gray-50"
            >
                @if ($child['icon'])
                    <x-dynamic-component :component="'heroicon-o-'.$child['icon']" class="h-5 w-5 shrink-0 text-gray-400" />
                @endif
                {{ $child['label'] }}
            </a>
        @endforeach
    </div>
</x-layouts.app>
