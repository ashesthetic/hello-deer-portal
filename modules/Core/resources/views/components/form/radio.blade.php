@props(['label' => null, 'name', 'options' => [], 'selected' => null, 'help' => null])
@php $selectedValue = old($name, $selected); @endphp
<fieldset>
    @if ($label)
        <legend class="mb-1 block text-sm font-medium text-gray-700">{{ $label }}</legend>
    @endif
    <div class="space-y-2">
        @foreach ($options as $optionValue => $optionLabel)
            <label class="flex min-h-11 items-center gap-2 text-sm text-gray-700">
                <input
                    type="radio"
                    name="{{ $name }}"
                    value="{{ $optionValue }}"
                    @checked((string) $selectedValue === (string) $optionValue)
                    {{ $attributes->merge(['class' => 'h-5 w-5 border-gray-300 text-gray-900 focus:ring-gray-900 disabled:cursor-not-allowed disabled:opacity-50']) }}
                >
                {{ $optionLabel }}
            </label>
        @endforeach
    </div>
    @if ($help)
        <p class="mt-1 text-xs text-gray-500">{{ $help }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</fieldset>
