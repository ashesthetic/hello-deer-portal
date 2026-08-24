@props(['item' => null])

<x-form.input label="Name" name="name" value="{{ $item->name ?? '' }}" required />

<x-form.input label="Quantity" name="quantity" type="text" inputmode="numeric" value="{{ $item->quantity ?? 0 }}" required />

<x-form.money label="Unit price" name="unit_price" value="{{ $item ? $item->unit_price_cents->toDecimalString() : '' }}" required />

<x-form.textarea label="Notes" name="notes" value="{{ old('notes', $item->notes ?? '') }}" />
