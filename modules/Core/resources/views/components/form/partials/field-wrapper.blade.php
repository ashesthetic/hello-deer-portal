{{--
    Shared label/required-marker/help-text/error-message chrome for every
    x-form.* field component — the one place that markup is written, so a
    new field type never re-duplicates it. Every x-form.* field wraps its
    actual <input>/<select>/<textarea> in this via its $slot.
--}}
@props(['name', 'id' => null, 'label' => null, 'required' => false, 'help' => null])
@php $id ??= $name; @endphp
<div>
    @if ($label)
        <label for="{{ $id }}" class="mb-1 block text-sm font-medium text-gray-700">
            {{ $label }}
            @if ($required)
                <span class="text-red-600" aria-hidden="true">*</span>
                <span class="sr-only"> (required)</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if ($help)
        <p class="mt-1 text-xs text-gray-500">{{ $help }}</p>
    @endif

    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
