{{--
    Contract: `value` is always a plain decimal string ("18.50"), never a
    Money instance and never Money::format()'s locale-display string
    ("$18.50"). Read direction — caller passes
    $model->amount_cents?->toDecimalString(). Write direction is untouched
    by this component: the form request / MoneyCast::set() layer accepts
    the raw dollar string and converts it via Money::fromDollars(...).
    See Modules\Core\ValueObjects\Money and Modules\Core\Casts\MoneyCast.

    Entry is calculator/POS-style "shift" typing, not free text — see
    x-form.partials.decimal-field's docblock and
    modules/Core/resources/js/decimal-input.js.
--}}
@props(['label' => null, 'name', 'required' => false, 'help' => null, 'id' => null])
@php
    $id ??= $name;
    $value = old($name, $attributes->get('value'));
@endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <x-form.partials.decimal-field :name="$name" :id="$id" :value="$value" :scale="2" prefix="$" {{ $attributes->except('value') }} />
</x-form.partials.field-wrapper>
