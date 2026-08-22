<x-layouts.guest title="Page not found">
    <x-card class="text-center">
        <p class="text-sm font-medium text-gray-500">404</p>
        <p class="mt-2 text-base font-semibold text-gray-900">Page not found.</p>
        <p class="mt-1 text-sm text-gray-500">That page doesn't exist, or you don't have access to it.</p>
        <x-button href="{{ url('/') }}" class="mt-6">Go home</x-button>
    </x-card>
</x-layouts.guest>
