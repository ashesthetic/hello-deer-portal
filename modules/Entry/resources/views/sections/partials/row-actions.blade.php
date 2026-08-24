@props(['section'])
<div class="inline-flex items-center gap-4">
    <x-deleted-badge :record="$section" />

    @if ($section->trashed())
        {{-- Read-only once trashed — restore is the only available action. --}}
        <form method="POST" action="{{ route('entry.sections.restore', $section) }}" class="inline">
            @csrf
            <x-button type="submit" variant="link" class="text-green-700 hover:text-green-800">Restore</x-button>
        </form>
    @else
        <a href="{{ route('entry.sections.edit', $section) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Edit</a>

        <button
            type="button"
            x-data
            @click="$dispatch('open-modal', 'delete-section-{{ $section->id }}')"
            class="text-sm font-medium text-red-600 hover:text-red-700"
        >
            Delete
        </button>

        <x-modal :name="'delete-section-'.$section->id" title="Delete section">
            @include('entry::sections.partials.delete-modal', ['section' => $section])
        </x-modal>
    @endif
</div>
