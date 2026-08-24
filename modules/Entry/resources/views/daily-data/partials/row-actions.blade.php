@props(['dailyEntry'])
<div class="inline-flex items-center gap-4">
    <x-deleted-badge :record="$dailyEntry" />

    <a href="{{ route('entry.daily-data.show', $dailyEntry) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">View</a>

    @if ($dailyEntry->trashed())
        {{-- Read-only once trashed — restore is the only available action. --}}
        <form method="POST" action="{{ route('entry.daily-data.restore', $dailyEntry) }}" class="inline">
            @csrf
            <x-button type="submit" variant="link" class="text-green-700 hover:text-green-800">Restore</x-button>
        </form>
    @else
        <a href="{{ route('entry.daily-data.edit', $dailyEntry) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Edit</a>

        <button
            type="button"
            x-data
            @click="$dispatch('open-modal', 'delete-daily-entry-{{ $dailyEntry->id }}')"
            class="text-sm font-medium text-red-600 hover:text-red-700"
        >
            Delete
        </button>

        <x-modal :name="'delete-daily-entry-'.$dailyEntry->id" title="Delete daily entry">
            @include('entry::daily-data.partials.delete-modal', ['dailyEntry' => $dailyEntry])
        </x-modal>
    @endif
</div>
