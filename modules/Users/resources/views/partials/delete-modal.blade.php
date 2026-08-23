@props(['subject'])
<form method="POST" action="{{ route('users.destroy', $subject) }}" class="space-y-4">
    @csrf
    @method('DELETE')

    <p class="text-sm text-gray-700">
        Delete <span class="font-medium text-gray-900">{{ $subject->displayName() }}</span>? This is a soft delete —
        the record can be restored later by a super admin.
    </p>

    <div>
        <label for="reason-{{ $subject->id }}" class="mb-1 block text-sm font-medium text-gray-700">Reason (required)</label>
        <textarea
            id="reason-{{ $subject->id }}"
            name="reason"
            rows="2"
            required
            class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
        ></textarea>
    </div>

    <div class="flex justify-end gap-3">
        <x-button type="button" variant="secondary" @click="$dispatch('close-modal')">Cancel</x-button>
        <x-button type="submit" variant="danger">Delete</x-button>
    </div>
</form>
