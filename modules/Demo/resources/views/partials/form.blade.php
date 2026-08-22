@props(['item' => null])

<x-input label="Name" name="name" value="{{ $item->name ?? '' }}" required />

<x-input label="Quantity" name="quantity" type="text" inputmode="numeric" value="{{ $item->quantity ?? 0 }}" required />

<x-money-input label="Unit price" name="unit_price" value="{{ $item ? $item->unit_price_cents->toDecimalString() : '' }}" required />

<div>
    <label for="notes" class="mb-1 block text-sm font-medium text-gray-700">Notes</label>
    <textarea
        id="notes"
        name="notes"
        rows="3"
        class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
    >{{ old('notes', $item->notes ?? '') }}</textarea>
    @error('notes')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
