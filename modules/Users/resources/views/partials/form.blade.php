@props(['subject' => null, 'confidential' => null, 'teams' => []])
@php
    /** @var \App\Models\User|null $subject */
    /** @var \Modules\Users\Models\EmployeeConfidential|null $confidential */
    $assignableRoles = \Modules\Core\Enums\Role::assignableBy(auth()->user()->role);
@endphp

{{-- 1. Identity --}}
<x-card>
    <h2 class="mb-4 text-base font-semibold text-gray-900">Identity</h2>
    <div class="space-y-4">
        <x-input label="Full legal name" name="full_legal_name" :value="old('full_legal_name', $subject?->full_legal_name)" required />
        <x-input label="Preferred name" name="preferred_name" :value="old('preferred_name', $subject?->preferred_name)" />
        <x-input label="Date of birth" name="date_of_birth" type="date" :value="old('date_of_birth', $subject?->date_of_birth?->format('Y-m-d'))" required />
    </div>
</x-card>

{{-- 2. Contact & Address --}}
<x-card class="mt-4">
    <h2 class="mb-4 text-base font-semibold text-gray-900">Contact &amp; Address</h2>
    <div class="space-y-4">
        <x-address-fields
            :street-address-value="$subject?->street_address"
            :postal-code-value="$subject?->postal_code"
            :province-value="$subject?->province?->value"
            :country-value="$subject?->country?->value"
        />
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <x-input label="Phone" name="phone" type="tel" inputmode="tel" :value="old('phone', $subject ? \Modules\Core\Support\Format::displayPhone($subject->phone) : null)" required />
            <x-input label="Alternate phone" name="alternate_phone" type="tel" inputmode="tel" :value="old('alternate_phone', $subject ? \Modules\Core\Support\Format::displayPhone($subject->alternate_phone) : null)" />
        </div>
    </div>
</x-card>

{{-- 3. Emergency Contact --}}
<x-card class="mt-4">
    <h2 class="mb-4 text-base font-semibold text-gray-900">Emergency Contact</h2>
    <div class="space-y-4">
        <x-input label="Name" name="ec_name" :value="old('ec_name', $subject?->ec_name)" required />
        @php $selectedRelationship = old('ec_relationship', $subject?->ec_relationship?->value); @endphp
        <x-select label="Relationship" name="ec_relationship" :value="$selectedRelationship">
            <option value="">Select…</option>
            @foreach (\Modules\Users\Enums\Relationship::cases() as $relationship)
                <option value="{{ $relationship->value }}" @selected($selectedRelationship === $relationship->value)>{{ $relationship->label() }}</option>
            @endforeach
        </x-select>

        <x-address-fields
            prefix="ec_"
            :street-address-value="$subject?->ec_street_address"
            :postal-code-value="$subject?->ec_postal_code"
            :province-value="$subject?->ec_province?->value"
            :country-value="$subject?->ec_country?->value"
        />

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <x-input label="Phone" name="ec_phone" type="tel" inputmode="tel" :value="old('ec_phone', $subject ? \Modules\Core\Support\Format::displayPhone($subject->ec_phone) : null)" required />
            <x-input label="Alternate phone" name="ec_alternate_phone" type="tel" inputmode="tel" :value="old('ec_alternate_phone', $subject ? \Modules\Core\Support\Format::displayPhone($subject->ec_alternate_phone) : null)" />
        </div>
    </div>
</x-card>

{{-- 4. Work Authorization --}}
<x-card class="mt-4">
    <h2 class="mb-4 text-base font-semibold text-gray-900">Work Authorization</h2>
    <div class="space-y-4">
        @php $selectedStatusInCanada = old('status_in_canada', $confidential?->status_in_canada?->value); @endphp
        <x-select label="Status in Canada" name="status_in_canada" :value="$selectedStatusInCanada">
            <option value="">Select…</option>
            @foreach (\Modules\Users\Enums\StatusInCanada::cases() as $status)
                <option value="{{ $status->value }}" @selected($selectedStatusInCanada === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </x-select>

        @if ($subject && $confidential)
            <x-users::sin-field :masked="$confidential->maskedSinNumber()" :user-id="$subject->id" />
            <x-input label="New SIN (optional)" name="sin_number" inputmode="numeric" value="{{ old('sin_number') }}" />
            <p class="text-xs text-gray-500">Leave blank to keep the current number — only fill this in to change it.</p>
        @else
            <x-input label="SIN" name="sin_number" inputmode="numeric" value="{{ old('sin_number') }}" required />
        @endif

        <x-input label="Status expiry date" name="status_expiry_date" type="date" :value="old('status_expiry_date', $confidential?->status_expiry_date?->format('Y-m-d'))" />
        <p class="text-xs text-gray-500">Required if status is Work Permit or Study Permit, or if the SIN begins with 9.</p>
    </div>
</x-card>

{{-- 5. Employment --}}
<x-card class="mt-4">
    <h2 class="mb-4 text-base font-semibold text-gray-900">Employment</h2>
    <div class="space-y-4">
        {{-- Config-driven for now — graduates to a Tools lookup (same shape as Teams) once it needs to be editable without a deploy. --}}
        @php $selectedPosition = old('position', $subject?->position); @endphp
        <x-select label="Position" name="position" :value="$selectedPosition">
            <option value="">Select…</option>
            @foreach (config('users.positions', []) as $position)
                <option value="{{ $position }}" @selected($selectedPosition === $position)>{{ $position }}</option>
            @endforeach
        </x-select>

        @php $selectedTeamId = old('team_id', $subject?->team_id); @endphp
        <x-select label="Team" name="team_id" :value="$selectedTeamId">
            <option value="">None</option>
            @foreach ($teams as $team)
                <option value="{{ $team->id }}" @selected((string) $selectedTeamId === (string) $team->id)>{{ $team->name }}</option>
            @endforeach
        </x-select>

        <x-input label="Hire date" name="hire_date" type="date" :value="old('hire_date', $subject?->hire_date?->format('Y-m-d'))" required />

        <x-money-input label="Hourly wage" name="hourly_wage" :value="old('hourly_wage', $confidential?->hourly_wage_cents?->toDecimalString())" required />

        @php $selectedStatus = old('status', $subject?->status?->value); @endphp
        <x-select label="Employment status" name="status" :value="$selectedStatus">
            @foreach (\Modules\Users\Enums\EmploymentStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </x-select>

        @php $selectedRole = old('role', $subject?->role?->value); @endphp
        <x-select label="Role" name="role" :value="$selectedRole">
            @foreach ($assignableRoles as $role)
                <option value="{{ $role->value }}" @selected($selectedRole === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </x-select>
    </div>
</x-card>

{{-- Files --}}
<x-card class="mt-4">
    <h2 class="mb-4 text-base font-semibold text-gray-900">Files</h2>
    <div class="space-y-4">
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Photo</label>
            @if ($subject?->photo_path)
                <div class="mb-2 flex items-center gap-3">
                    <x-avatar :src="route('users.photo', $subject)" :name="$subject->displayName()" size="lg" />
                    <span class="text-sm text-gray-500">Current photo — choose a file below to replace it.</span>
                </div>
            @endif
            <input type="file" name="photo" accept="image/png,image/jpeg" class="block w-full text-sm text-gray-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-gray-100 file:px-4 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200">
            @error('photo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">ID document</label>
            @if ($confidential?->id_file_path)
                <p class="mb-2 text-sm text-gray-600">Current: <a href="{{ route('users.id-file', $subject) }}" class="text-gray-900 underline">{{ $confidential->id_file_original_name }}</a> — choose a file below to replace it.</p>
            @endif
            <input type="file" name="id_file" accept="application/pdf,image/png,image/jpeg" class="block w-full text-sm text-gray-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-gray-100 file:px-4 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200">
            @error('id_file') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Work permit</label>
            @if ($confidential?->work_permit_file_path)
                <p class="mb-2 text-sm text-gray-600">Current: <a href="{{ route('users.work-permit-file', $subject) }}" class="text-gray-900 underline">{{ $confidential->work_permit_file_original_name }}</a> — choose a file below to replace it.</p>
            @endif
            <input type="file" name="work_permit_file" accept="application/pdf,image/png,image/jpeg" class="block w-full text-sm text-gray-600 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-gray-100 file:px-4 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200">
            @error('work_permit_file') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>
</x-card>

@if (! $subject)
    <x-card class="mt-4">
        <h2 class="mb-4 text-base font-semibold text-gray-900">Login</h2>
        <div class="space-y-4">
            <x-input label="Email" name="email" type="email" inputmode="email" :value="old('email')" required />
            <x-input label="Password" name="password" type="password" required />
            <x-input label="Confirm password" name="password_confirmation" type="password" required />
        </div>
    </x-card>
@else
    <x-card class="mt-4">
        <h2 class="mb-4 text-base font-semibold text-gray-900">Login</h2>
        <div class="space-y-4">
            <x-input label="Email" name="email" type="email" inputmode="email" :value="old('email', $subject->email)" required />
            <x-input label="New password (optional)" name="password" type="password" />
            <x-input label="Confirm new password" name="password_confirmation" type="password" />
        </div>
    </x-card>
@endif
