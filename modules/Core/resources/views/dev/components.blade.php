<x-layouts.app title="Components">
    <x-page-header title="Component gallery" subtitle="Every x-form.* field in every state — local only. See .claude/rules/forms.md." />

    <div class="space-y-6">
        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.input</h2>
            <div class="space-y-4">
                <x-form.input label="Empty" name="demo_input_empty" help="Help text renders here." />
                <x-form.input label="Filled" name="demo_input_filled" value="Some value" />
                <x-form.input label="Required" name="demo_input_required" required />
                <x-form.input label="With error" name="demo_input" value="Bad value" />
                <x-form.input label="Disabled" name="demo_input_disabled" value="Can't touch this" disabled />
                <x-form.input label="Readonly" name="demo_input_readonly" value="Look but don't touch" readonly />
                <x-form.input label="Numeric (inputmode=decimal)" name="demo_input_numeric" type="text" inputmode="decimal" />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.textarea</h2>
            <div class="space-y-4">
                <x-form.textarea label="Empty" name="demo_textarea_empty" help="Up to 500 characters." />
                <x-form.textarea label="Filled" name="demo_textarea_filled" value="Some longer note text goes here." />
                <x-form.textarea label="With error" name="demo_textarea" value="Too short" />
                <x-form.textarea label="Disabled" name="demo_textarea_disabled" value="Locked" disabled />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.select</h2>
            <div class="space-y-4">
                <x-form.select label="Empty" name="demo_select_empty" :options="['a' => 'Option A', 'b' => 'Option B']" placeholder="Select…" />
                <x-form.select label="Filled" name="demo_select_filled" :options="['a' => 'Option A', 'b' => 'Option B']" value="b" />
                <x-form.select label="With error" name="demo_select" :options="['a' => 'Option A', 'b' => 'Option B']" placeholder="Select…" />
                <x-form.select label="Disabled" name="demo_select_disabled" :options="['a' => 'Option A']" value="a" disabled />
                <x-form.select
                    label="Searchable (auto, >8 options)"
                    name="demo_select_searchable"
                    :options="collect(range(1, 20))->mapWithKeys(fn ($n) => [$n => 'Team '.$n])->all()"
                />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.multiselect</h2>
            <div class="space-y-4">
                @php
                    $galleryDepartments = collect(range(1, 12))->mapWithKeys(fn ($n) => [$n => "Department {$n}"])->all();
                    $galleryManyOptions = collect(range(1, 200))->mapWithKeys(fn ($n) => [$n => "Option {$n}"])->all();
                @endphp
                <x-form.multiselect label="Empty" name="demo_multiselect_empty" :options="$galleryDepartments" />
                <x-form.multiselect label="A few selected" name="demo_multiselect_filled" :options="$galleryDepartments" :selected="['2', '5']" />
                <x-form.multiselect label="Many options (perf check, ~200)" name="demo_multiselect_many" :options="$galleryManyOptions" />
                <x-form.multiselect label="With error" name="demo_multiselect" :options="$galleryDepartments" />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.date</h2>
            <div class="space-y-4">
                <x-form.date label="Empty" name="demo_date_empty" />
                <x-form.date label="Filled" name="demo_date_filled" :value="\Modules\Core\Support\AppDate::forDateInput(now())" />
                <x-form.date label="With error" name="demo_date" />
                <x-form.date label="Disabled" name="demo_date_disabled" :value="\Modules\Core\Support\AppDate::forDateInput(now())" disabled />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.money</h2>
            <div class="space-y-4">
                <x-form.money label="Empty" name="demo_money_empty" />
                <x-form.money label="Filled" name="demo_money_filled" :value="\Modules\Core\ValueObjects\Money::fromCents(1850)->toDecimalString()" />
                <x-form.money label="With error" name="demo_money" value="not a number" />
                <x-form.money label="Disabled" name="demo_money_disabled" :value="\Modules\Core\ValueObjects\Money::fromCents(1850)->toDecimalString()" disabled />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.percentage</h2>
            <div class="space-y-4">
                <x-form.percentage label="Empty" name="demo_percentage_empty" />
                <x-form.percentage label="Filled (positive)" name="demo_percentage_filled" :value="\Modules\Core\ValueObjects\Percentage::fromBasisPoints(1250)->toPercentString()" />
                <x-form.percentage label="Filled (negative)" name="demo_percentage_negative" :value="\Modules\Core\ValueObjects\Percentage::fromBasisPoints(-525)->toPercentString()" />
                <x-form.percentage label="With error" name="demo_percentage" value="not a number" />
                <x-form.percentage label="Disabled" name="demo_percentage_disabled" :value="\Modules\Core\ValueObjects\Percentage::fromBasisPoints(1250)->toPercentString()" disabled />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.fuel-volume</h2>
            <div class="space-y-4">
                <x-form.fuel-volume label="Empty" name="demo_fuel_volume_empty" />
                <x-form.fuel-volume label="Filled" name="demo_fuel_volume_filled" :value="\Modules\Core\ValueObjects\FuelVolume::fromLitres('40.00')->toLitres()" />
                <x-form.fuel-volume label="With error" name="demo_fuel_volume" value="not a number" />
                <x-form.fuel-volume label="Disabled" name="demo_fuel_volume_disabled" :value="\Modules\Core\ValueObjects\FuelVolume::fromLitres('40.00')->toLitres()" disabled />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.quantity</h2>
            <p class="mb-4 text-sm text-gray-500">A generic scaled-decimal field — scale/prefix/suffix are caller-supplied, for a display unit x-form.money/x-form.fuel-volume don't already cover. Built for FuelVolume's tank-gauge readings.</p>
            <div class="space-y-4">
                <x-form.quantity label="TC Volume (L)" name="demo_quantity_volume" :scale="3" suffix="L" :value="\Modules\Core\ValueObjects\FuelVolume::fromLitres('12345.678')->toLitres()" />
                <x-form.quantity label="Product Height (cm)" name="demo_quantity_height" :scale="2" suffix="cm" :value="\Modules\Core\ValueObjects\ProductHeight::fromCentimetres('179.32')->toCentimetres()" />
                <x-form.quantity label="Price per Litre" name="demo_quantity_price" :scale="3" prefix="$" suffix="/L" :value="\Modules\Core\ValueObjects\FuelPrice::fromDollarsPerLitre('1.459')->toDollarsPerLitre()" />
                <x-form.quantity label="With error" name="demo_quantity" :scale="3" suffix="L" value="not a number" />
                <x-form.quantity label="Disabled" name="demo_quantity_disabled" :scale="3" suffix="L" :value="\Modules\Core\ValueObjects\FuelVolume::fromLitres('12345.678')->toLitres()" disabled />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.file</h2>
            <div class="space-y-4">
                <x-form.file label="Empty" name="demo_file_empty" accept="image/png,image/jpeg" />
                <x-form.file label="Existing photo" name="demo_file_avatar" variant="avatar" existing-url="https://placehold.co/96x96" existing-label="current.jpg" capture="environment" accept="image/*" />
                <x-form.file label="Existing document" name="demo_file_link" variant="link" existing-url="#" existing-label="passport-scan.pdf" accept="application/pdf,image/*" />
                <x-form.file label="With error" name="demo_file" />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.checkbox / radio / toggle</h2>
            <div class="space-y-4">
                <x-form.checkbox label="Unchecked" name="demo_checkbox_unchecked" />
                <x-form.checkbox label="Checked" name="demo_checkbox_checked" :checked="true" />
                <x-form.checkbox label="Disabled" name="demo_checkbox_disabled" disabled />
                <x-form.radio label="Radio group" name="demo_radio" :options="['x' => 'Option X', 'y' => 'Option Y']" selected="x" />
                <x-form.toggle label="Off" name="demo_toggle_off" />
                <x-form.toggle label="On" name="demo_toggle_on" :checked="true" />
            </div>
        </x-card>

        <x-form.section title="x-form.section — closed by default" :open="false">
            This body is collapsed until tapped/clicked open.
        </x-form.section>
        <x-form.section title="x-form.section — open by default" :open="true">
            This body starts expanded.
        </x-form.section>
        <x-form.section title="x-form.section — with a summary slot" :open="false">
            <x-slot:summary>$1,234.56</x-slot:summary>
            The summary renders next to the chevron even while collapsed —
            a live subtotal a caller can check without expanding the panel.
        </x-form.section>
        <x-form.section title="x-form.section — :collapsible=false (the field-group role)" :collapsible="false">
            No toggle button, no chevron — always open. This is what a
            plain titled form section ("field group") is: x-form.section
            with the collapse switched off, not a separate component.
        </x-form.section>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.repeater</h2>
            <div class="space-y-4">
                <x-form.repeater name="demo_repeater_empty" label="Empty (min 1)" :initial="[]" :min="1" />
                <x-form.repeater name="demo_repeater_filled" label="Filled" :initial="['1001', '1002', '1003']" :min="1" />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.repeater (object rows)</h2>
            <p class="mb-4 text-sm text-gray-500">The `fields` prop switches to a list of small objects per row — FuelVolume's Added Fuel delivery tickets (ticket number + volume) are the first user of this shape.</p>
            <div class="space-y-4">
                <x-form.repeater
                    name="demo_repeater_deliveries"
                    label="Deliveries"
                    :min="0"
                    add-label="Add delivery"
                    :fields="[
                        ['name' => 'ticket_number', 'label' => 'Ticket #', 'type' => 'text'],
                        ['name' => 'volume_ml', 'label' => 'Volume (L)', 'type' => 'decimal'],
                    ]"
                    :initial="[['id' => '', 'ticket_number' => 'BOL-104822', 'volume_ml' => '9000.000']]"
                />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.time-field</h2>
            <p class="mb-4 text-sm text-gray-500">A combobox — generated presets (from slot-starts/slot-ends/slot-interval) plus a lenient typed value: "9:35 am", "9:35am", "935", and "09:35" all resolve to the same thing on blur. Built for Modules\Employee's Schedule feature — see .claude/rules/forms.md.</p>
            <div class="space-y-4">
                <x-form.time-field label="Empty" name="demo_time_empty" />
                <x-form.time-field label="Filled" name="demo_time_filled" value="9:00am" />
                <x-form.time-field label="Outside the preset range (4:15am — accepted silently, no warning)" name="demo_time_outside_range" value="4:15am" />
                <x-form.time-field label="With error" name="demo_time" value="not a time" />
                <x-form.time-field label="Disabled" name="demo_time_disabled" value="9:00am" disabled />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.week-picker</h2>
            <p class="mb-4 text-sm text-gray-500">The selectable weeks from Modules\Core\ValueObjects\ScheduleWeek::selectableWindow() as a radio-card list — disabled and marked when a week already has a schedule.</p>
            <div class="space-y-4">
                <x-form.week-picker
                    label="Week"
                    name="demo_week_picker"
                    :weeks="array_slice(\Modules\Core\ValueObjects\ScheduleWeek::selectableWindow(), 0, 3)"
                    :existing-weeks="[\Modules\Core\ValueObjects\ScheduleWeek::current()->next()->startDate->toDateString()]"
                />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.employee-picker</h2>
            <p class="mb-4 text-sm text-gray-500">Searchable employee select, fed by Modules\Users\Contracts\ActiveEmployeeReader — a $current employee not in the active set (deactivated since being assigned) still appears, badged "(inactive)", never silently dropped.</p>
            <div class="space-y-4">
                <x-form.employee-picker label="Active only" name="demo_employee_picker_empty" :options="['1' => 'Jordan Lee', '2' => 'Casey Morgan']" />
                <x-form.employee-picker
                    label="With a deactivated current selection"
                    name="demo_employee_picker_inactive"
                    :options="['1' => 'Jordan Lee', '2' => 'Casey Morgan']"
                    :current="['id' => '3', 'name' => 'Former Employee']"
                    value="3"
                />
            </div>
        </x-card>

        <x-card class="mt-4">
            <h2 class="mb-4 text-base font-semibold text-gray-900">x-form.actions</h2>
            <p class="mb-4 text-sm text-gray-500">Renders as a sticky save/cancel bar on mobile, inline on desktop — scroll to the bottom of this page on a phone-width viewport to see it settle above the bottom nav.</p>
        </x-card>
    </div>

    <x-form.actions cancel-href="{{ route('dev.components') }}" save-label="Example Save" />
</x-layouts.app>
