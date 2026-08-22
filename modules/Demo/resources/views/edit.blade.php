<x-layouts.app title="Edit demo item">
    <x-page-header title="Edit demo item" />

    <x-card>
        <form method="POST" action="{{ route('demo.items.update', $item) }}" class="space-y-4">
            @csrf
            @method('PUT')

            @include('demo::partials.form')

            <div class="flex justify-end gap-3 pt-2">
                <x-button href="{{ route('demo.items.index') }}" variant="secondary">Cancel</x-button>
                <x-button type="submit">Save</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
