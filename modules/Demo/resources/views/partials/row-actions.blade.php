<div class="inline-flex items-center gap-4">
    @can('update', $item)
        <a href="{{ route('demo.items.edit', $item) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Edit</a>
    @endcan

    @can('delete', $item)
        <form method="POST" action="{{ route('demo.items.destroy', $item) }}" onsubmit="return confirm('Delete this item?')" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">Delete</button>
        </form>
    @endcan
</div>
