@props(['subject', 'limit' => 20, 'withCorrelated' => false])

{{--
    Reverse-chronological, grouped by correlation_id — see
    Modules\Core\Http\Controllers\AuditHistoryController. Lazy-loaded via
    Alpine (fetch), not a full page load or an SPA framework — matches
    "Blade + Tailwind v4 + Alpine.js, no SPA framework" in CLAUDE.md.
    Renders nothing at all (not a 403) for a viewer who can't see it, per
    the "hide actions, don't disable" UI convention in
    .claude/rules/blade-ui.md.

    with-correlated: also pulls in every audit row (any subject_type)
    sharing a correlation_id with one of $subject's own rows — the "and
    its children" view a parent record with cascade-deleted/created
    children wants (Daily Data's show page, e.g.), without the caller
    needing to enumerate every child row's own type/id. Off by default
    so every existing single-subject usage (Sections, Users, ...) is
    unaffected.
--}}
@can('view-audit-history')
    <div
        x-data="{
            baseUrl: @js(route('audit-log.history')),
            subjectType: @js($subject::class),
            subjectId: @js((string) $subject->getKey()),
            withCorrelated: @js($withCorrelated),
            groups: [],
            nextCursor: null,
            loading: false,
            loaded: false,
            async load() {
                if (this.loading) return;
                this.loading = true;
                const params = new URLSearchParams({ subject_type: this.subjectType, subject_id: this.subjectId });
                if (this.withCorrelated) params.set('with_correlated', '1');
                if (this.nextCursor) params.set('before', this.nextCursor);
                try {
                    const response = await fetch(this.baseUrl + '?' + params.toString(), { headers: { Accept: 'application/json' } });
                    if (response.ok) {
                        const data = await response.json();
                        for (const group of data.groups) { group._expanded = false; }
                        this.groups.push(...data.groups);
                        this.nextCursor = data.next_cursor;
                    }
                } finally {
                    this.loading = false;
                    this.loaded = true;
                }
            },
        }"
        x-init="load()"
        {{ $attributes }}
    >
        <template x-if="loading && groups.length === 0">
            <p class="text-sm text-gray-500">Loading history…</p>
        </template>

        <template x-if="loaded && !loading && groups.length === 0">
            <x-empty-state>No changes recorded yet.</x-empty-state>
        </template>

        <div class="space-y-3">
            <template x-for="group in groups" :key="group.correlation_id">
                <x-card>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-medium text-gray-900" x-text="group.actor.name ?? 'System'"></p>
                                <span
                                    x-show="group.actor.role"
                                    class="inline-flex items-center rounded-full bg-gray-50 px-2 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-500/20"
                                    x-text="group.actor.role"
                                ></span>
                            </div>
                            <p class="text-xs text-gray-500" x-text="group.summary.join(', ')"></p>
                        </div>
                        <time
                            class="shrink-0 text-xs text-gray-500"
                            :title="group.occurred_at"
                            x-text="$dt.relative(group.occurred_at)"
                        ></time>
                    </div>

                    <button
                        type="button"
                        class="mt-2 min-h-11 text-xs font-medium text-gray-600 underline"
                        x-show="group.entries.length > 0"
                        @click="group._expanded = !group._expanded"
                        x-text="group._expanded ? 'Hide details' : 'Show details'"
                    ></button>

                    <div class="mt-3 space-y-3 border-t border-gray-100 pt-3" x-show="group._expanded" x-cloak>
                        <template x-for="entry in group.entries" :key="entry.column">
                            <div
                                x-data="{ expanded: false }"
                                class="text-sm"
                            >
                                <p class="text-xs font-medium uppercase tracking-wide text-gray-500" x-text="entry.label"></p>
                                <p class="text-gray-900">
                                    <span x-text="expanded ? entry.old_full : entry.old"></span>
                                    <span class="mx-1 text-gray-400">&rarr;</span>
                                    <span x-text="expanded ? entry.new_full : entry.new"></span>
                                </p>
                                <button
                                    type="button"
                                    class="text-xs text-gray-500 underline"
                                    x-show="entry.old !== entry.old_full || entry.new !== entry.new_full"
                                    @click="expanded = !expanded"
                                    x-text="expanded ? 'Show less' : 'Show more'"
                                ></button>
                            </div>
                        </template>
                        <p class="text-xs text-gray-400" x-show="group.entries.length === 0">
                            No field-level detail recorded for this tier.
                        </p>
                    </div>
                </x-card>
            </template>
        </div>

        <div class="mt-3" x-show="nextCursor">
            {{-- x-bind:disabled, not the :disabled shorthand — on a Blade
                 *component* tag, a leading ":" is Blade's own dynamic-prop
                 syntax (evaluated as PHP at compile time, not passed
                 through to Alpine), so `:disabled="loading"` tries to
                 resolve `loading` as a PHP constant and fails. The
                 shorthand only auto-passes-through on a plain HTML tag. --}}
            <x-button variant="secondary" type="button" @click="load()" x-bind:disabled="loading">
                <span x-text="loading ? 'Loading…' : 'Load more'"></span>
            </x-button>
        </div>
    </div>
@endcan
