@php
    $isReadOnly = auth()->user()->cannot('update', $subject);
@endphp
<x-layouts.app :title="$subject->displayName()">
    <x-page-header :title="$subject->displayName()" :subtitle="$subject->position">
        <x-slot:actions>
            @can('update', $subject)
                <x-button href="{{ route('users.edit', $subject) }}" variant="secondary">Edit</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($isReadOnly)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Read-only — a super admin's record can only be edited by another super admin.
        </div>
    @endif

    <x-deleted-badge :record="$subject" class="mb-4 inline-flex" />

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <x-card class="md:col-span-1">
            <div class="flex flex-col items-center text-center">
                <x-avatar :src="$subject->photo_path ? route('users.photo', $subject) : null" :name="$subject->displayName()" size="lg" />
                <p class="mt-3 text-base font-semibold text-gray-900">{{ $subject->displayName() }}</p>
                <p class="text-sm text-gray-500">{{ $subject->full_legal_name }}</p>
                <div class="mt-3 flex gap-2">
                    <x-role-badge :role="$subject->role" />
                    <x-status-badge :status="$subject->status" />
                </div>
            </div>
        </x-card>

        <x-card class="md:col-span-2">
            <h2 class="mb-3 text-base font-semibold text-gray-900">Contact</h2>
            <dl class="grid grid-cols-1 gap-x-4 gap-y-2 text-sm md:grid-cols-2">
                <div><dt class="text-gray-500">Email</dt><dd class="text-gray-900">{{ $subject->email }}</dd></div>
                <div><dt class="text-gray-500">Phone</dt><dd class="text-gray-900">{{ \Modules\Core\Support\Format::displayPhone($subject->phone) }}</dd></div>
                <div><dt class="text-gray-500">Address</dt><dd class="text-gray-900">{{ $subject->street_address }}, {{ $subject->province?->label() }} {{ $subject->postal_code }}, {{ $subject->country?->label() }}</dd></div>
                <div><dt class="text-gray-500">Date of birth</dt><dd class="text-gray-900"><x-datetime :value="$subject->date_of_birth" format="dateMedium" /></dd></div>
            </dl>

            <h2 class="mb-3 mt-6 text-base font-semibold text-gray-900">Emergency Contact</h2>
            <dl class="grid grid-cols-1 gap-x-4 gap-y-2 text-sm md:grid-cols-2">
                <div><dt class="text-gray-500">Name</dt><dd class="text-gray-900">{{ $subject->ec_name }} ({{ $subject->ec_relationship?->label() }})</dd></div>
                <div><dt class="text-gray-500">Phone</dt><dd class="text-gray-900">{{ \Modules\Core\Support\Format::displayPhone($subject->ec_phone) }}</dd></div>
                <div class="md:col-span-2"><dt class="text-gray-500">Address</dt><dd class="text-gray-900">{{ $subject->ec_street_address }}, {{ $subject->ec_province?->label() }} {{ $subject->ec_postal_code }}, {{ $subject->ec_country?->label() }}</dd></div>
            </dl>

            <h2 class="mb-3 mt-6 text-base font-semibold text-gray-900">Employment</h2>
            <dl class="grid grid-cols-1 gap-x-4 gap-y-2 text-sm md:grid-cols-2">
                <div><dt class="text-gray-500">Position</dt><dd class="text-gray-900">{{ $subject->position }}</dd></div>
                <div><dt class="text-gray-500">Team</dt><dd class="text-gray-900">{{ $subject->team?->name ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Hire date</dt><dd class="text-gray-900"><x-datetime :value="$subject->hire_date" format="dateMedium" /></dd></div>
            </dl>

            @if ($confidential)
                <h2 class="mb-3 mt-6 text-base font-semibold text-gray-900">Work Authorization &amp; Pay</h2>
                <dl class="grid grid-cols-1 gap-x-4 gap-y-3 text-sm md:grid-cols-2">
                    <div><dt class="text-gray-500">Status in Canada</dt><dd class="text-gray-900">{{ $confidential->status_in_canada?->label() }}</dd></div>
                    <div><dt class="text-gray-500">Status expiry</dt><dd class="text-gray-900"><x-datetime :value="$confidential->status_expiry_date" format="dateMedium" /></dd></div>
                    <div><dt class="mb-1 text-gray-500">SIN</dt><dd><x-users::sin-field :masked="$confidential->maskedSinNumber()" :user-id="$subject->id" /></dd></div>
                    <div><dt class="text-gray-500">Hourly wage</dt><dd class="text-gray-900">{{ $confidential->hourly_wage_cents?->format() }}</dd></div>
                    <div>
                        <dt class="text-gray-500">ID document</dt>
                        <dd class="text-gray-900">
                            @if ($confidential->id_file_path)
                                <a href="{{ route('users.id-file', $subject) }}" class="underline">{{ $confidential->id_file_original_name }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Work permit</dt>
                        <dd class="text-gray-900">
                            @if ($confidential->work_permit_file_path)
                                <a href="{{ route('users.work-permit-file', $subject) }}" class="underline">{{ $confidential->work_permit_file_original_name }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>
            @endif
        </x-card>
    </div>

    <x-card class="mt-4">
        <x-audit-history :subject="$subject" />
    </x-card>
</x-layouts.app>
