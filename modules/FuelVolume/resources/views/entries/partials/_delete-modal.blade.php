@props(['fuelVolumeEntry'])
<form method="POST" action="{{ route('fuel-volume.entries.destroy', $fuelVolumeEntry) }}" class="space-y-4">
    @csrf
    @method('DELETE')

    <p class="text-sm text-gray-700">
        Delete the fuel volume entry for <span class="font-medium text-gray-900">{{ $fuelVolumeEntry->business_date->dateMedium() }}</span>?
        This is a soft delete — the record and its three grade rows (and any delivery tickets) can be restored later by a super admin.
        FuelVolumeEntry is Financial tier, so a reason is required either way.
    </p>

    <x-form.textarea label="Reason" name="reason" :id="'fuel-volume-entry-reason-'.$fuelVolumeEntry->id" rows="2" required />

    <div class="flex justify-end gap-3">
        <x-button type="button" variant="secondary" @click="$dispatch('close-modal')">Cancel</x-button>
        <x-button type="submit" variant="danger">Delete</x-button>
    </div>
</form>
