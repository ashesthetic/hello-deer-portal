<div class="inline-flex items-center gap-4">
    <x-deleted-badge :record="$expense" />

    @if ($expense->trashed())
        {{-- Read-only once trashed — restore is the only available action, see .claude/rules/soft-deletes.md --}}
        @can('restore', $expense)
            <form method="POST" action="{{ route('demo.expenses.restore', $expense) }}" class="inline">
                @csrf
                <x-button type="submit" variant="link" class="text-green-700 hover:text-green-800">Restore</x-button>
            </form>
        @endcan
    @else
        @can('delete', $expense)
            <form method="POST" action="{{ route('demo.expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this expense? A reason is required.')" class="inline-flex items-center gap-2">
                @csrf
                @method('DELETE')
                <div class="flex-1">
                    <x-form.input name="reason" :id="'reason-'.$expense->id" required placeholder="Reason" />
                </div>
                <x-button type="submit" variant="link" class="text-red-600 hover:text-red-700">Delete</x-button>
            </form>
        @endcan
    @endif
</div>
