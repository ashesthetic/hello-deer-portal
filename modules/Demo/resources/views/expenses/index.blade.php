<x-layouts.app title="Demo Expenses">
    <x-page-header title="Demo Expenses" subtitle="The soft-delete system's proof model — Financial-tier, cascades to line items, deletion requires a reason." />

    <x-table
        :columns="[
            ['key' => 'vendor_name', 'label' => 'Vendor'],
            ['key' => 'amount_display', 'label' => 'Amount'],
            ['key' => 'status', 'label' => 'Status'],
        ]"
        :rows="$expenses->getCollection()->map(fn ($expense) => [
            'vendor_name' => $expense->vendor_name,
            'amount_display' => $expense->amount_cents->format(),
            'status' => $expense->trashed() ? 'Deleted' : 'Active',
            'model' => $expense,
        ])"
        :actions="fn ($row) => view('demo::expenses.partials.row-actions', ['expense' => $row['model']])->render()"
        empty="No expenses yet."
    />

    <div class="mt-4">
        {{ $expenses->links() }}
    </div>
</x-layouts.app>
