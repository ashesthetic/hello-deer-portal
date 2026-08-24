{{--
    Contract: `value` is always a plain decimal string ("12.50" or
    "-5.25"), never a Percentage instance and never Percentage::format()'s
    display string ("12.50%"). Read direction — caller passes
    $model->profit_percentage_basis_points?->toPercentString(). Write
    direction is untouched by this component: the form request /
    PercentageCast::set() layer accepts the raw string and converts it
    via Percentage::fromPercent(...). Unlike x-form.money, a leading "-"
    is a normal input here, not an error — see
    Modules\Core\ValueObjects\Percentage and
    Modules\Core\Casts\PercentageCast.

    Entry is calculator/POS-style "shift" typing, not free text, with `-`
    toggling sign — see x-form.partials.decimal-field's docblock and
    modules/Core/resources/js/decimal-input.js.
--}}
@props(['label' => null, 'name', 'required' => false, 'help' => null, 'id' => null])
@php
    $id ??= $name;
    $value = old($name, $attributes->get('value'));
@endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <x-form.partials.decimal-field :name="$name" :id="$id" :value="$value" :scale="2" :allow-negative="true" suffix="%" {{ $attributes->except('value') }} />
</x-form.partials.field-wrapper>
