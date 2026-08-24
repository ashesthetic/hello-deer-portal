{{--
    Contract: `value` is always a plain decimal string ("18.50"), never a
    Money instance and never Money::format()'s locale-display string
    ("$18.50"). Read direction — caller passes
    $model->amount_cents?->toDecimalString(). Write direction is untouched
    by this component: the form request / MoneyCast::set() layer accepts
    the raw dollar string and converts it via Money::fromDollars(...).
    See Modules\Core\ValueObjects\Money and Modules\Core\Casts\MoneyCast.
--}}
@props(['label' => null, 'name', 'required' => false, 'help' => null, 'id' => null])
@php
    $id ??= $name;
    $value = old($name, $attributes->get('value'));
@endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-base text-gray-400">$</span>
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="text"
            inputmode="decimal"
            autocomplete="off"
            {{ $attributes->except('value')->merge(['class' => 'block min-h-11 w-full rounded-lg border border-gray-300 py-2 pl-7 pr-3 text-right text-base tabular-nums focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 read-only:bg-gray-50']) }}
            value="{{ $value }}"
        >
    </div>
</x-form.partials.field-wrapper>
