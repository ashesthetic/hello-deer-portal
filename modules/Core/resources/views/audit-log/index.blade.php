<x-layouts.app title="Audit Log">
    <x-page-header title="Audit Log" subtitle="Every audited change, across every model." />

    <x-card class="mb-6">
        <form method="GET" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-form.select
                name="user_id"
                label="User"
                :options="collect($users)->mapWithKeys(fn ($option) => [$option->id => $option->name])"
                placeholder="Any user"
                :value="request('user_id')"
            />

            <x-form.select
                name="subject_type"
                label="Record type"
                :options="collect($subjectTypes)->mapWithKeys(fn ($type) => [$type => class_basename($type)])"
                placeholder="Any type"
                :value="request('subject_type')"
            />

            <x-form.select
                name="event"
                label="Event"
                :options="collect($events)->mapWithKeys(fn ($event) => [$event => ucfirst(str_replace('_', ' ', $event))])"
                placeholder="Any event"
                :value="request('event')"
            />

            <x-form.select
                name="tier"
                label="Tier"
                :options="collect($tiers)->mapWithKeys(fn ($tier) => [$tier->value => $tier->label()])"
                placeholder="Any tier"
                :value="request('tier')"
            />

            <x-form.date name="from" label="From" value="{{ request('from') }}" />
            <x-form.date name="to" label="To" value="{{ request('to') }}" />

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-2">
                <x-button type="submit">Filter</x-button>
                <x-button variant="secondary" href="{{ route('audit-log.index') }}">Clear</x-button>
            </div>
        </form>
    </x-card>

    <x-table
        :columns="[
            ['label' => 'Record', 'key' => 'subject_label'],
            ['label' => 'Event', 'key' => 'event_label'],
            ['label' => 'Tier', 'key' => 'tier_label'],
            ['label' => 'Actor', 'key' => 'actor_label'],
            ['label' => 'When', 'key' => 'when'],
        ]"
        :rows="$audits->getCollection()->map(fn ($audit) => [
            'subject_label' => $audit->subject_label,
            'event_label' => ucfirst(str_replace('_', ' ', $audit->event)),
            'tier_label' => $audit->tier->label(),
            'actor_label' => $audit->user_name ?? 'System',
            'when' => $audit->created_at?->smart(),
        ])"
        empty="No audit rows match these filters."
    />

    <div class="mt-4">
        {{ $audits->links() }}
    </div>
</x-layouts.app>
