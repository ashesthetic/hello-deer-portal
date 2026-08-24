@props(['dailyEntry'])
<form method="POST" action="{{ route('entry.daily-data.destroy', $dailyEntry) }}" class="space-y-4">
    @csrf
    @method('DELETE')

    <p class="text-sm text-gray-700">
        Delete the entry for <span class="font-medium text-gray-900">{{ $dailyEntry->business_date->dateMedium() }}</span>?
        This is a soft delete — the record and every shift/card/category row under it can be restored later by a super admin.
        DailyEntry is Financial tier, so a reason is required either way.
    </p>

    <x-form.textarea label="Reason" name="reason" :id="'daily-entry-reason-'.$dailyEntry->id" rows="2" required />

    <div class="flex justify-end gap-3">
        <x-button type="button" variant="secondary" @click="$dispatch('close-modal')">Cancel</x-button>
        <x-button type="submit" variant="danger">Delete</x-button>
    </div>
</form>
