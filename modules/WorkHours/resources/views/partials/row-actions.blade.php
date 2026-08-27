{{--
    Same shape as FuelVolume's own row-actions.blade.php: View always
    shown, Edit links to the same route whether or not the row is
    currently locked (the edit page itself renders read-only with a
    banner when it is), a trashed row shows only Restore.
--}}
@props(['workHour'])
<div class="inline-flex items-center gap-4">
    <x-deleted-badge :record="$workHour" />

    <a href="{{ route('work-hours.show', $workHour) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">View</a>

    @if ($workHour->trashed())
        <form method="POST" action="{{ route('work-hours.restore', $workHour) }}" class="inline">
            @csrf
            <x-button type="submit" variant="link" class="text-green-700 hover:text-green-800">Restore</x-button>
        </form>
    @else
        <a href="{{ route('work-hours.edit', $workHour) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Edit</a>
    @endif
</div>
