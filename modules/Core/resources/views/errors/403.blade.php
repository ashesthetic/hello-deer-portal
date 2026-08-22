<x-layouts.guest title="Forbidden">
    <x-card class="text-center">
        <p class="text-sm font-medium text-gray-500">403</p>
        <p class="mt-2 text-base font-semibold text-gray-900">You don't have access to this.</p>
        <p class="mt-1 text-sm text-gray-500">If this seems wrong, check with a manager.</p>
        <x-button href="{{ url('/') }}" class="mt-6">Go home</x-button>
    </x-card>
</x-layouts.guest>
