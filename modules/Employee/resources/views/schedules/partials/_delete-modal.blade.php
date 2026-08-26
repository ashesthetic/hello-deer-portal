@props(['schedule'])
<form method="POST" action="{{ route('employee.schedules.destroy', $schedule) }}" class="space-y-4">
    @csrf
    @method('DELETE')

    <p class="text-sm text-gray-700">
        Delete the schedule for <span class="font-medium text-gray-900">{{ \Modules\Core\ValueObjects\ScheduleWeek::for($schedule->week_start_date)->label() }}</span>?
        This is a soft delete — the schedule and all of its shifts can be restored later by a super admin.
    </p>

    <x-form.textarea label="Reason" name="reason" :id="'schedule-reason-'.$schedule->id" rows="2" required />

    <div class="flex justify-end gap-3">
        <x-button type="button" variant="secondary" @click="$dispatch('close-modal')">Cancel</x-button>
        <x-button type="submit" variant="danger">Delete</x-button>
    </div>
</form>
