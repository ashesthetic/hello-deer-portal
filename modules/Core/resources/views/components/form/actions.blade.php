@props(['cancelHref' => null, 'cancelLabel' => 'Cancel', 'saveLabel' => 'Save'])
<div class="sticky bottom-4 z-10 mt-6 flex justify-end gap-3 rounded-xl border border-gray-200 bg-white p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-lg md:static md:bottom-auto md:border-0 md:bg-transparent md:p-0 md:pb-0 md:shadow-none">
    @if ($cancelHref)
        <x-button type="button" variant="secondary" :href="$cancelHref">{{ $cancelLabel }}</x-button>
    @endif
    {{ $slot ?? '' }}
    <x-button type="submit">{{ $saveLabel }}</x-button>
</div>
