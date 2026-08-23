@props(['team' => null])

<x-input label="Name" name="name" :value="old('name', $team?->name)" required />

<div>
    <label for="description" class="mb-1 block text-sm font-medium text-gray-700">Description</label>
    <textarea
        id="description"
        name="description"
        rows="3"
        class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
    >{{ old('description', $team?->description) }}</textarea>
    @error('description')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<label class="flex min-h-11 items-center gap-2 text-sm text-gray-700">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $team?->is_active ?? true)) class="h-4 w-4 rounded border-gray-300">
    Active
</label>
