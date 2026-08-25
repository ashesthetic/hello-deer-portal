{{--
    A plain HTML5 date input — this component never calls AppDate. `value`
    must already be a plain 'Y-m-d' string by the time it reaches here:
    Modules\Core\Support\AppDate::forDateInput($carbonOrNull) is the
    sanctioned way to get one from a date-cast model attribute. Never pass
    the result of AppDate::parse() here — parse()'s contract goes the
    other direction (lenient text -> a CarbonImmutable instant, for
    submit-time normalization in a form request), not view-time pre-fill.
--}}
@props(['label' => null, 'name', 'required' => false, 'help' => null, 'id' => null])
@php
    $id ??= $name;
    $value = old($name, $attributes->get('value'));
@endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="date"
        {{ $attributes->except('value')->merge(['class' => 'block min-h-11 w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 read-only:bg-gray-50']) }}
        value="{{ $value }}"
    >
</x-form.partials.field-wrapper>
