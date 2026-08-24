{{--
    variant="link"   — an existing document: "Current: {existingLabel}"
                        as a link to $existingUrl (id/work-permit docs).
    variant="avatar"  — an existing photo: <x-avatar> preview (the photo
                        field).
    capture           — pass "environment"/"user" to launch the mobile
                        camera directly for an image field; leave null for
                        a document field where gallery/file-pick or
                        drag-drop is more likely wanted.
--}}
@props([
    'label' => null,
    'name',
    'required' => false,
    'help' => null,
    'id' => null,
    'existingUrl' => null,
    'existingLabel' => null,
    'variant' => 'link',
    'accept' => null,
    'capture' => null,
])
@php $id ??= $name; @endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    @if ($existingUrl)
        <div class="mb-2">
            @if ($variant === 'avatar')
                <div class="flex items-center gap-3">
                    <x-avatar :src="$existingUrl" :name="$existingLabel ?? ''" size="lg" />
                    <span class="text-sm text-gray-500">Current photo — choose a file below to replace it.</span>
                </div>
            @else
                <p class="text-sm text-gray-600">
                    Current: <a href="{{ $existingUrl }}" class="text-gray-900 underline">{{ $existingLabel }}</a> — choose a file below to replace it.
                </p>
            @endif
        </div>
    @endif

    <div
        x-data="{ dragging: false, fileName: null }"
        @dragover.prevent="dragging = true"
        @dragleave.prevent="dragging = false"
        @drop.prevent="dragging = false; $refs['{{ $id }}_input'].files = $event.dataTransfer.files; fileName = $event.dataTransfer.files[0]?.name ?? null"
        class="rounded-lg"
        :class="dragging ? 'ring-2 ring-gray-900' : ''"
    >
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="file"
            x-ref="{{ $id }}_input"
            @if ($accept) accept="{{ $accept }}" @endif
            @if ($capture) capture="{{ $capture }}" @endif
            @change="fileName = $event.target.files[0]?.name ?? null"
            {{ $attributes->merge(['class' => 'block min-h-11 w-full text-sm text-gray-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-gray-100 file:px-4 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200']) }}
        >
        <p class="mt-1 text-xs text-gray-500" x-show="fileName" x-text="fileName" style="display: none"></p>
    </div>
</x-form.partials.field-wrapper>
