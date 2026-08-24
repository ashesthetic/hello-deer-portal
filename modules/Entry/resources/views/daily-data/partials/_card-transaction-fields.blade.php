{{--
    One terminal's card fields — rendered twice (pos, afd) from the same
    partial and Modules\Entry\Enums\CardBrand's case list, so the two
    panels can't drift apart. `$terminal` is a Modules\Entry\Enums\
    Terminal case; `$cardTransaction` is the existing
    DailyEntryCardTransaction row for pre-fill on edit, or null on
    create/for a terminal with no row yet.

    old() and value are resolved explicitly here with the DOT-notation
    key ("card_transactions.pos.visa_cents"), not left to x-form.money's
    own internal old(name, ...) call — Laravel's old-input store and
    validation error bag both key a nested field by dots, but name here
    is necessarily the BRACKET-notation HTML attribute
    ("card_transactions[pos][visa_cents]") PHP needs to parse the
    submission into a nested array. Every dot-key is computed into a
    plain PHP variable in a php block below, not inline inside a value
    attribute — Blade's component-tag attribute compiler does not
    reliably evaluate a PHP string built from escaped double quotes
    inside an already-double-quoted attribute (confirmed: it silently
    emits the raw, unevaluated expression as literal text instead of
    running it — the actual bug this rewrite fixes). Also worth noting
    for the next person editing this file: Blade's directive scanner
    reads a directive-shaped word even inside a doc comment like this
    one, so this paragraph avoids writing that word with its leading
    symbol at all. One accepted consequence of the bracket/dot split
    itself: an inline error on one of these specific fields won't
    highlight red on this exact field (the error bag key is also
    dot-notation, same mismatch) — the same trade-off x-form.repeater's
    rows already accept, see that component's own comment.
--}}
@props(['terminal', 'cardTransaction' => null])
@php
    $bracketPrefix = "card_transactions[{$terminal->value}]";
    $dotPrefix = "card_transactions.{$terminal->value}";
@endphp
<div class="space-y-3">
    @foreach (\Modules\Entry\Enums\CardBrand::cases() as $brand)
        @php
            $column = $brand->column();
            $value = old("{$dotPrefix}.{$column}", $cardTransaction?->{$column}?->toDecimalString());
        @endphp
        <x-form.money label="{{ $brand->label() }}" name="{{ $bracketPrefix }}[{{ $column }}]" :value="$value" />
    @endforeach
    @php
        $debitValue = old("{$dotPrefix}.debit_transaction_count", $cardTransaction?->debit_transaction_count);
        $creditValue = old("{$dotPrefix}.credit_transaction_count", $cardTransaction?->credit_transaction_count);
    @endphp
    <x-form.input label="Debit Transaction Count" name="{{ $bracketPrefix }}[debit_transaction_count]" inputmode="numeric" :value="$debitValue" />
    <x-form.input label="Credit Transaction Count" name="{{ $bracketPrefix }}[credit_transaction_count]" inputmode="numeric" :value="$creditValue" />
</div>
