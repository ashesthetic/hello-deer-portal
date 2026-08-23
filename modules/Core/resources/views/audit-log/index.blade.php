<x-layouts.app title="Audit Log">
    <x-page-header title="Audit Log" subtitle="Every audited change, across every model." />

    <x-card class="mb-6">
        <form method="GET" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-select name="user_id" label="User">
                <option value="">Any user</option>
                @foreach ($users as $option)
                    <option value="{{ $option->id }}" @selected(request('user_id') == $option->id)>{{ $option->name }}</option>
                @endforeach
            </x-select>

            <x-select name="subject_type" label="Record type">
                <option value="">Any type</option>
                @foreach ($subjectTypes as $type)
                    <option value="{{ $type }}" @selected(request('subject_type') === $type)>{{ class_basename($type) }}</option>
                @endforeach
            </x-select>

            <x-select name="event" label="Event">
                <option value="">Any event</option>
                @foreach ($events as $event)
                    <option value="{{ $event }}" @selected(request('event') === $event)>{{ ucfirst(str_replace('_', ' ', $event)) }}</option>
                @endforeach
            </x-select>

            <x-select name="tier" label="Tier">
                <option value="">Any tier</option>
                @foreach ($tiers as $tier)
                    <option value="{{ $tier->value }}" @selected(request('tier') === $tier->value)>{{ $tier->label() }}</option>
                @endforeach
            </x-select>

            <x-input type="date" name="from" label="From" value="{{ request('from') }}" />
            <x-input type="date" name="to" label="To" value="{{ request('to') }}" />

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
