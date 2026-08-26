{{--
    Same shape as FuelVolume's own row-actions.blade.php: View always
    shown, Edit gated by SchedulePolicy (manager+, admin+ once the week
    has ended), Delete gated separately (admin+) — both hidden entirely
    rather than a disabled button (.claude/rules/blade-ui.md) — and a
    trashed row shows only Restore.
--}}
@props(['schedule'])
<div class="inline-flex items-center gap-4">
    <x-deleted-badge :record="$schedule" />

    <a href="{{ route('employee.schedules.show', $schedule) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">View</a>

    @if ($schedule->trashed())
        {{-- Read-only once trashed — restore is the only available action. --}}
        <form method="POST" action="{{ route('employee.schedules.restore', $schedule) }}" class="inline">
            @csrf
            <x-button type="submit" variant="link" class="text-green-700 hover:text-green-800">Restore</x-button>
        </form>
    @else
        @can('update', $schedule)
            <a href="{{ route('employee.schedules.edit', $schedule) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Edit</a>
        @endcan

        @can('delete', $schedule)
            <button
                type="button"
                x-data
                @click="$dispatch('open-modal', 'delete-schedule-{{ $schedule->id }}')"
                class="text-sm font-medium text-red-600 hover:text-red-700"
            >
                Delete
            </button>

            <x-modal :name="'delete-schedule-'.$schedule->id" title="Delete schedule">
                @include('employee::schedules.partials._delete-modal', ['schedule' => $schedule])
            </x-modal>
        @endcan
    @endif
</div>
