<x-layouts.app title="Sections">
    <x-page-header title="Sections">
        <x-slot:actions>
            <x-button href="{{ route('entry.sections.create') }}">Add section</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-deleted-records-banner />

    <form method="GET" class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-4">
        <div class="md:col-span-2">
            <x-form.input type="search" name="search" value="{{ request('search') }}" placeholder="Search by name…" />
        </div>
        <x-form.select name="active" :options="['1' => 'Active', '0' => 'Inactive']" placeholder="All sections" :value="request('active')" />
        <div class="flex gap-2">
            <x-button type="submit" variant="secondary">Filter</x-button>
            <x-button href="{{ route('entry.sections.index') }}" variant="secondary">Reset</x-button>
        </div>
    </form>

    <x-table
        :columns="[
            ['key' => 'name', 'label' => 'Name'],
            ['key' => 'departments_count', 'label' => 'Departments'],
            ['key' => 'profit_percentage', 'label' => 'Profit %'],
            ['key' => 'status', 'label' => 'Status'],
        ]"
        :rows="$sections->getCollection()->map(fn ($section) => [
            'name' => $section->name.($section->trashed() ? ' (deleted)' : ''),
            'departments_count' => $section->departments_count,
            'profit_percentage' => $section->profit_percentage_basis_points->format(),
            'status' => $section->is_active ? 'Active' : 'Inactive',
            'model' => $section,
        ])"
        :actions="fn ($row) => view('entry::sections.partials.row-actions', ['section' => $row['model']])->render()"
        empty="No sections found."
    />

    <div class="mt-4">
        {{ $sections->links() }}
    </div>
</x-layouts.app>
