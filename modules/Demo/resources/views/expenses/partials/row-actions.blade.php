<div class="inline-flex items-center gap-4">
    <x-deleted-badge :record="$expense" />

    @if ($expense->trashed())
        {{-- Read-only once trashed — restore is the only available action, see .claude/rules/soft-deletes.md --}}
        @can('restore', $expense)
            <form method="POST" action="{{ route('demo.expenses.restore', $expense) }}" class="inline">
                @csrf
                <button type="submit" class="text-sm font-medium text-green-700 hover:text-green-800">Restore</button>
            </form>
        @endcan
    @else
        @can('delete', $expense)
            <form method="POST" action="{{ route('demo.expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this expense? A reason is required.')" class="inline-flex items-center gap-2">
                @csrf
                @method('DELETE')
                <input type="text" name="reason" required placeholder="Reason" class="min-h-11 rounded-md border-gray-300 text-sm">
                <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">Delete</button>
            </form>
        @endcan
    @endif
</div>
