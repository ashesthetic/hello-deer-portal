{{--
    Same shape as Daily Data's own row-actions.blade.php: View always
    shown, Edit links to the same route whether or not the entry is
    currently locked (the edit page itself renders read-only with a
    banner when it is — see FuelVolumeEntryController::edit()'s own
    docblock), Delete is admin+ only via @can (hidden entirely, never a
    disabled button — .claude/rules/blade-ui.md) and a trashed row shows
    only Restore.
--}}
@props(['fuelVolumeEntry'])
<div class="inline-flex items-center gap-4">
    <x-deleted-badge :record="$fuelVolumeEntry" />

    <a href="{{ route('fuel-volume.entries.show', $fuelVolumeEntry) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">View</a>

    @if ($fuelVolumeEntry->trashed())
        {{-- Read-only once trashed — restore is the only available action. --}}
        <form method="POST" action="{{ route('fuel-volume.entries.restore', $fuelVolumeEntry) }}" class="inline">
            @csrf
            <x-button type="submit" variant="link" class="text-green-700 hover:text-green-800">Restore</x-button>
        </form>
    @else
        <a href="{{ route('fuel-volume.entries.edit', $fuelVolumeEntry) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Edit</a>

        @can('delete', $fuelVolumeEntry)
            <button
                type="button"
                x-data
                @click="$dispatch('open-modal', 'delete-fuel-volume-entry-{{ $fuelVolumeEntry->id }}')"
                class="text-sm font-medium text-red-600 hover:text-red-700"
            >
                Delete
            </button>

            <x-modal :name="'delete-fuel-volume-entry-'.$fuelVolumeEntry->id" title="Delete fuel volume entry">
                @include('fuel-volume::entries.partials._delete-modal', ['fuelVolumeEntry' => $fuelVolumeEntry])
            </x-modal>
        @endcan
    @endif
</div>
