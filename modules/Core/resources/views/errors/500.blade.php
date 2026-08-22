<x-layouts.guest title="Something went wrong">
    <x-card class="text-center">
        <p class="text-sm font-medium text-gray-500">500</p>
        <p class="mt-2 text-base font-semibold text-gray-900">Something went wrong on our end.</p>
        <p class="mt-1 text-sm text-gray-500">Try again in a moment. If it keeps happening, tell a manager.</p>
        <x-button href="{{ url('/') }}" class="mt-6">Go home</x-button>
    </x-card>
</x-layouts.guest>
