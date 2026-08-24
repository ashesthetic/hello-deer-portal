@props(['section' => null, 'departmentOptions' => [], 'selectedDepartmentIds' => []])

<x-card>
    <div class="space-y-4">
        <x-form.input label="Name" name="name" :value="$section?->name" required />
        <x-form.textarea label="Description" name="description" :value="$section?->description" />
        <x-form.toggle label="Active" name="is_active" :checked="$section?->is_active ?? true" />
        <x-form.multiselect
            label="Departments"
            name="department_ids"
            :options="$departmentOptions"
            :selected="$selectedDepartmentIds"
            help="Search to filter; select as many as apply."
        />
    </div>
</x-card>
