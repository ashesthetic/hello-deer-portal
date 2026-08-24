@props(['section'])
<form method="POST" action="{{ route('entry.sections.destroy', $section) }}" class="space-y-4">
    @csrf
    @method('DELETE')

    <p class="text-sm text-gray-700">
        Delete <span class="font-medium text-gray-900">{{ $section->name }}</span>? This is a soft delete —
        the record (and its department assignments) can be restored later by a super admin.
    </p>

    <x-form.textarea label="Reason" name="reason" :id="'section-reason-'.$section->id" rows="2" required />

    <div class="flex justify-end gap-3">
        <x-button type="button" variant="secondary" @click="$dispatch('close-modal')">Cancel</x-button>
        <x-button type="submit" variant="danger">Delete</x-button>
    </div>
</form>
