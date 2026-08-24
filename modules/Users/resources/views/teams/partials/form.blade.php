@props(['team' => null])

<x-form.input label="Name" name="name" :value="old('name', $team?->name)" required />

<x-form.textarea label="Description" name="description" :value="old('description', $team?->description)" />

<x-form.toggle label="Active" name="is_active" :checked="old('is_active', $team?->is_active ?? true)" />
