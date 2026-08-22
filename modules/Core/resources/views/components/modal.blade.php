@props(['name', 'title' => null])
<div
    x-data="{ open: false }"
    x-cloak
    x-show="open"
    @open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    @close-modal.window="open = false"
    @keydown.escape.window="open = false"
    class="fixed inset-0 z-50"
    style="display: none"
>
    <div class="fixed inset-0 bg-gray-900/50" @click="open = false"></div>

    <div class="fixed inset-0 flex items-end justify-center p-0 md:items-center md:p-4">
        <div
            @click.stop
            x-show="open"
            x-transition
            class="max-h-[90vh] w-full overflow-y-auto rounded-t-2xl bg-white p-4 md:max-w-lg md:rounded-2xl md:p-6"
        >
            @if ($title)
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">{{ $title }}</h2>
                    <button @click="open = false" class="-mr-2 flex min-h-11 min-w-11 items-center justify-center text-gray-400 hover:text-gray-600">
                        &times;
                    </button>
                </div>
            @endif

            {{ $slot }}
        </div>
    </div>
</div>
