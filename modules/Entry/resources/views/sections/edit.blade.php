<x-layouts.app :title="'Edit '.$section->name">
    <x-page-header :title="'Edit '.$section->name" />

    <form method="POST" action="{{ route('entry.sections.update', $section) }}" class="space-y-4">
        @csrf
        @method('PUT')

        @include('entry::sections.partials.form', [
            'section' => $section,
            'departmentOptions' => $departmentOptions,
            'selectedDepartmentIds' => $selectedDepartmentIds,
        ])

        <x-form.actions cancel-href="{{ route('entry.sections.index') }}" />
    </form>
</x-layouts.app>
