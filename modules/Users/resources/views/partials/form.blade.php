@props(['subject' => null, 'confidential' => null, 'teams' => []])
@php
    /** @var \App\Models\User|null $subject */
    /** @var \Modules\Users\Models\EmployeeConfidential|null $confidential */
    $assignableRoles = \Modules\Core\Enums\Role::assignableBy(auth()->user()->role);
@endphp

{{-- 1. Identity --}}
<x-form.section title="Identity" :open="true">
    <div class="space-y-4">
        <x-form.input label="Full legal name" name="full_legal_name" :value="old('full_legal_name', $subject?->full_legal_name)" required />
        <x-form.input label="Preferred name" name="preferred_name" :value="old('preferred_name', $subject?->preferred_name)" />
        <x-form.date label="Date of birth" name="date_of_birth" :value="old('date_of_birth', \Modules\Core\Support\AppDate::forDateInput($subject?->date_of_birth))" required />
    </div>
</x-form.section>

{{-- 2. Contact & Address --}}
<x-form.section title="Contact & Address">
    <div class="space-y-4">
        <x-address-fields
            :street-address-value="$subject?->street_address"
            :postal-code-value="$subject?->postal_code"
            :province-value="$subject?->province?->value"
            :country-value="$subject?->country?->value"
        />
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <x-form.input label="Phone" name="phone" type="tel" inputmode="tel" :value="old('phone', $subject ? \Modules\Core\Support\Format::displayPhone($subject->phone) : null)" required />
            <x-form.input label="Alternate phone" name="alternate_phone" type="tel" inputmode="tel" :value="old('alternate_phone', $subject ? \Modules\Core\Support\Format::displayPhone($subject->alternate_phone) : null)" />
        </div>
    </div>
</x-form.section>

{{-- 3. Emergency Contact --}}
<x-form.section title="Emergency Contact">
    <div class="space-y-4">
        <x-form.input label="Name" name="ec_name" :value="old('ec_name', $subject?->ec_name)" required />
        <x-form.select
            label="Relationship"
            name="ec_relationship"
            :options="collect(\Modules\Users\Enums\Relationship::cases())->mapWithKeys(fn ($relationship) => [$relationship->value => $relationship->label()])"
            placeholder="Select…"
            :value="old('ec_relationship', $subject?->ec_relationship?->value)"
        />

        <x-address-fields
            prefix="ec_"
            :street-address-value="$subject?->ec_street_address"
            :postal-code-value="$subject?->ec_postal_code"
            :province-value="$subject?->ec_province?->value"
            :country-value="$subject?->ec_country?->value"
        />

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <x-form.input label="Phone" name="ec_phone" type="tel" inputmode="tel" :value="old('ec_phone', $subject ? \Modules\Core\Support\Format::displayPhone($subject->ec_phone) : null)" required />
            <x-form.input label="Alternate phone" name="ec_alternate_phone" type="tel" inputmode="tel" :value="old('ec_alternate_phone', $subject ? \Modules\Core\Support\Format::displayPhone($subject->ec_alternate_phone) : null)" />
        </div>
    </div>
</x-form.section>

{{-- 4. Work Authorization --}}
<x-form.section title="Work Authorization">
    <div class="space-y-4">
        <x-form.select
            label="Status in Canada"
            name="status_in_canada"
            :options="collect(\Modules\Users\Enums\StatusInCanada::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])"
            placeholder="Select…"
            :value="old('status_in_canada', $confidential?->status_in_canada?->value)"
        />

        @if ($subject && $confidential)
            <x-users::sin-field :masked="$confidential->maskedSinNumber()" :user-id="$subject->id" />
            <x-form.input label="New SIN (optional)" name="sin_number" inputmode="numeric" value="{{ old('sin_number') }}" help="Leave blank to keep the current number — only fill this in to change it." />
        @else
            <x-form.input label="SIN" name="sin_number" inputmode="numeric" value="{{ old('sin_number') }}" required />
        @endif

        <x-form.date
            label="Status expiry date"
            name="status_expiry_date"
            :value="old('status_expiry_date', \Modules\Core\Support\AppDate::forDateInput($confidential?->status_expiry_date))"
            help="Required if status is Work Permit or Study Permit, or if the SIN begins with 9."
        />
    </div>
</x-form.section>

{{-- 5. Employment --}}
<x-form.section title="Employment">
    <div class="space-y-4">
        {{-- Config-driven for now — graduates to a Tools lookup (same shape as Teams) once it needs to be editable without a deploy. --}}
        <x-form.select
            label="Position"
            name="position"
            :options="collect(config('users.positions', []))->mapWithKeys(fn ($position) => [$position => $position])"
            placeholder="Select…"
            :value="old('position', $subject?->position)"
        />

        <x-form.select
            label="Team"
            name="team_id"
            :options="$teams->pluck('name', 'id')"
            placeholder="None"
            :value="old('team_id', $subject?->team_id)"
        />

        <x-form.date label="Hire date" name="hire_date" :value="old('hire_date', \Modules\Core\Support\AppDate::forDateInput($subject?->hire_date))" required />

        <x-form.money label="Hourly wage" name="hourly_wage" :value="old('hourly_wage', $confidential?->hourly_wage_cents?->toDecimalString())" required />

        <x-form.select
            label="Employment status"
            name="status"
            :options="collect(\Modules\Users\Enums\EmploymentStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])"
            :value="old('status', $subject?->status?->value)"
        />

        <x-form.select
            label="Role"
            name="role"
            :options="collect($assignableRoles)->mapWithKeys(fn ($role) => [$role->value => $role->label()])"
            :value="old('role', $subject?->role?->value)"
        />
    </div>
</x-form.section>

{{-- Files --}}
<x-form.section title="Files">
    <div class="space-y-4">
        <x-form.file
            label="Photo"
            name="photo"
            accept="image/png,image/jpeg"
            capture="environment"
            variant="avatar"
            :existing-url="$subject?->photo_path ? route('users.photo', $subject) : null"
            :existing-label="$subject?->displayName()"
        />

        <x-form.file
            label="ID document"
            name="id_file"
            accept="application/pdf,image/png,image/jpeg"
            variant="link"
            :existing-url="$confidential?->id_file_path ? route('users.id-file', $subject) : null"
            :existing-label="$confidential?->id_file_original_name"
        />

        <x-form.file
            label="Work permit"
            name="work_permit_file"
            accept="application/pdf,image/png,image/jpeg"
            variant="link"
            :existing-url="$confidential?->work_permit_file_path ? route('users.work-permit-file', $subject) : null"
            :existing-label="$confidential?->work_permit_file_original_name"
        />
    </div>
</x-form.section>

@if (! $subject)
    <x-form.section title="Login">
        <div class="space-y-4">
            <x-form.input label="Email" name="email" type="email" inputmode="email" :value="old('email')" required />
            <x-form.input label="Password" name="password" type="password" required />
            <x-form.input label="Confirm password" name="password_confirmation" type="password" required />
        </div>
    </x-form.section>
@else
    <x-form.section title="Login">
        <div class="space-y-4">
            <x-form.input label="Email" name="email" type="email" inputmode="email" :value="old('email', $subject->email)" required />
            <x-form.input label="New password (optional)" name="password" type="password" />
            <x-form.input label="Confirm new password" name="password_confirmation" type="password" />
        </div>
    </x-form.section>
@endif
