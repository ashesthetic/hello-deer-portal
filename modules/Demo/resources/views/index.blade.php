<x-layouts.app title="Demo Items">
    <x-page-header title="Demo Items" subtitle="Proves the module pattern end to end — store scoping, audit trail, soft deletes, Money casting, a policy, a factory, a feature test.">
        <x-slot:actions>
            <x-button href="{{ route('demo.items.create') }}">Add item</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table
        :columns="[
            ['key' => 'name', 'label' => 'Name'],
            ['key' => 'quantity', 'label' => 'Qty'],
            ['key' => 'unit_price_display', 'label' => 'Unit price'],
        ]"
        :rows="$items->getCollection()->map(fn ($item) => [
            'name' => $item->name,
            'quantity' => $item->quantity,
            'unit_price_display' => $item->unit_price_cents->format(),
            'model' => $item,
        ])"
        :actions="fn ($row) => view('demo::partials.row-actions', ['item' => $row['model']])->render()"
        empty="No demo items yet — add one to see the full create/edit/delete flow."
    />

    <div class="mt-4">
        {{ $items->links() }}
    </div>
</x-layouts.app>
