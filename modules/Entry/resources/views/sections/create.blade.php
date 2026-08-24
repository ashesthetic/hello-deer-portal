<x-layouts.app title="Add section">
    <x-page-header title="Add section" />

    <form method="POST" action="{{ route('entry.sections.store') }}" class="space-y-4">
        @csrf

        @include('entry::sections.partials.form', ['departmentOptions' => $departmentOptions, 'selectedDepartmentIds' => []])

        <x-form.actions cancel-href="{{ route('entry.sections.index') }}" />
    </form>
</x-layouts.app>
