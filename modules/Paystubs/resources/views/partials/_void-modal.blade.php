{{--
    Same shape as FuelVolume's own _delete-modal.blade.php — Paystub is
    Financial tier, so a reason is required either way (a bare delete()
    throws MissingDeletionReasonException). A voided paystub's slot is
    reissuable, not gone — see PaystubGenerationService's own automatic
    reissue-linking.
--}}
@props(['paystub'])
<form method="POST" action="{{ route('paystubs.void', ['paystub' => $paystub->id]) }}" class="space-y-4">
    @csrf

    <p class="text-sm text-gray-700">
        Void the paystub for <span class="font-medium text-gray-900">{{ $paystub->employee_display_name_snapshot }}</span>,
        pay date <span class="font-medium text-gray-900">{{ $paystub->pay_date->dateMedium() }}</span>?
        This is a soft delete, not a correction — generate a replacement afterward from the Generate Paystubs page,
        which will link back to this one automatically as a reissue.
    </p>

    <x-form.textarea label="Reason" name="reason" :id="'paystub-void-reason-'.$paystub->id" rows="2" required />

    <div class="flex justify-end gap-3">
        <x-button type="button" variant="secondary" @click="$dispatch('close-modal')">Cancel</x-button>
        <x-button type="submit" variant="danger">Void</x-button>
    </div>
</form>
