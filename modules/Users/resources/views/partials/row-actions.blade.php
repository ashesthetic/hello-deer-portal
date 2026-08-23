@props(['subject'])
<div class="inline-flex items-center gap-4">
    <x-deleted-badge :record="$subject" />

    <a href="{{ route('users.show', $subject) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">View</a>

    @if ($subject->trashed())
        {{-- Read-only once trashed — restore is the only available action. --}}
        @can('restore', $subject)
            <form method="POST" action="{{ route('users.restore', $subject) }}" class="inline">
                @csrf
                <button type="submit" class="text-sm font-medium text-green-700 hover:text-green-800">Restore</button>
            </form>
        @endcan
    @else
        {{-- Absent entirely — not disabled — for an admin viewing a super
             admin, or for the actor's own row. See UserPolicy. --}}
        @can('update', $subject)
            <a href="{{ route('users.edit', $subject) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Edit</a>
        @endcan

        @can('delete', $subject)
            <button
                type="button"
                x-data
                @click="$dispatch('open-modal', 'delete-user-{{ $subject->id }}')"
                class="text-sm font-medium text-red-600 hover:text-red-700"
            >
                Delete
            </button>

            <x-modal :name="'delete-user-'.$subject->id" title="Delete user">
                @include('users::partials.delete-modal', ['subject' => $subject])
            </x-modal>
        @endcan
    @endif
</div>
