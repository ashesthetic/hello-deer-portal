@props(['section' => null, 'departmentOptions' => [], 'selectedDepartmentIds' => []])

<x-card>
    <div class="space-y-4">
        <x-form.input label="Name" name="name" :value="$section?->name" required />
        <x-form.textarea label="Description" name="description" :value="$section?->description" />
        <x-form.toggle label="Active" name="is_active" :checked="$section?->is_active ?? true" />
        <x-form.percentage
            label="Profit percentage"
            name="profit_percentage"
            :value="$section?->profit_percentage_basis_points?->toPercentString() ?? '0.00'"
            help="Can be negative, e.g. -5.25 for a section trading at a loss."
            required
        />
        <x-form.multiselect
            label="Departments"
            name="department_ids"
            :options="$departmentOptions"
            :selected="$selectedDepartmentIds"
            help="Search to filter; select as many as apply."
        />
    </div>
</x-card>
