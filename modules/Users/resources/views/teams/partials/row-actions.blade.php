@props(['team'])
<div class="inline-flex items-center gap-4">
    <a href="{{ route('users.teams.edit', $team) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Edit</a>

    <form method="POST" action="{{ route('users.teams.destroy', $team) }}" onsubmit="return confirm('Delete this team?')" class="inline">
        @csrf
        @method('DELETE')
        <x-button type="submit" variant="link" class="text-red-600 hover:text-red-700">Delete</x-button>
    </form>
</div>
