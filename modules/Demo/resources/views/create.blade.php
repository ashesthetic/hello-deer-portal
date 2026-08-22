<x-layouts.app title="Add demo item">
    <x-page-header title="Add demo item" />

    <x-card>
        <form method="POST" action="{{ route('demo.items.store') }}" class="space-y-4">
            @csrf

            @include('demo::partials.form')

            <div class="flex justify-end gap-3 pt-2">
                <x-button href="{{ route('demo.items.index') }}" variant="secondary">Cancel</x-button>
                <x-button type="submit">Save</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
