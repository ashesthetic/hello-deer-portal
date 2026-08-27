<x-layouts.app :title="'Work Hours — '.$workHour->work_date->dateMedium()">
    <x-page-header :title="$workHour->work_date->dateMedium()" subtitle="Work hours detail">
        <x-slot:actions>
            @can('update', $workHour)
                <x-button href="{{ route('work-hours.edit', $workHour) }}" variant="secondary">Edit</x-button>
            @endcan
            <x-button href="{{ route('work-hours.index') }}" variant="secondary">Back to list</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <x-deleted-badge :record="$workHour" />
    </div>

    <div class="space-y-4">
        <x-form.section title="Hours" :collapsible="false">
            <dl class="grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Employee</dt>
                    <dd class="text-gray-900">{{ $workHour->user?->name ?? "User #{$workHour->user_id}" }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Worked</dt>
                    <dd class="text-gray-900">{{ $workHour->worked_minutes->format() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Scheduled</dt>
                    <dd class="text-gray-900">{{ $workHour->scheduled_minutes?->format() ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Variance</dt>
                    @php $variance = $workHour->varianceMinutes(); @endphp
                    <dd class="text-gray-900">
                        @if ($variance === null)
                            —
                        @else
                            {{ $variance > 0 ? '+' : '' }}{{ \Modules\Core\ValueObjects\Duration::fromMinutes($variance)->format() }}
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Source</dt>
                    <dd class="text-gray-900">{{ $workHour->source->label() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Adjusted</dt>
                    <dd class="text-gray-900">
                        @if ($workHour->isAdjusted())
                            Yes, by {{ $workHour->adjuster?->name ?? 'someone' }} on <x-datetime :value="$workHour->adjusted_at" />
                        @else
                            No
                        @endif
                    </dd>
                </div>
            </dl>

            @if ($workHour->notes)
                <div class="mt-4">
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Notes</dt>
                    <dd class="text-gray-900">{{ $workHour->notes }}</dd>
                </div>
            @endif
        </x-form.section>

        <x-audit-history :subject="$workHour" :with-correlated="true" />

        @can('delete', $workHour)
            <x-form.section title="Delete" :collapsible="false">
                <button
                    type="button"
                    x-data
                    @click="$dispatch('open-modal', 'delete-work-hour-{{ $workHour->id }}')"
                    class="text-sm font-medium text-red-600 hover:text-red-700"
                >
                    Delete this entry
                </button>

                <x-modal :name="'delete-work-hour-'.$workHour->id" title="Delete work hours entry">
                    <form method="POST" action="{{ route('work-hours.destroy', $workHour) }}" class="space-y-4">
                        @csrf
                        @method('DELETE')
                        <x-form.textarea name="reason" label="Reason" required help="Recorded on the audit trail." />
                        <x-form.actions save-label="Delete" />
                    </form>
                </x-modal>
            </x-form.section>
        @endcan
    </div>
</x-layouts.app>
