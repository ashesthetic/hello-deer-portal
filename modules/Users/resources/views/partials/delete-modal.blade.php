@props(['subject'])
<form method="POST" action="{{ route('users.destroy', $subject) }}" class="space-y-4">
    @csrf
    @method('DELETE')

    <p class="text-sm text-gray-700">
        Delete <span class="font-medium text-gray-900">{{ $subject->displayName() }}</span>? This is a soft delete —
        the record can be restored later by a super admin.
    </p>

    <x-form.textarea label="Reason" name="reason" :id="'reason-'.$subject->id" rows="2" required />

    <div class="flex justify-end gap-3">
        <x-button type="button" variant="secondary" @click="$dispatch('close-modal')">Cancel</x-button>
        <x-button type="submit" variant="danger">Delete</x-button>
    </div>
</form>
