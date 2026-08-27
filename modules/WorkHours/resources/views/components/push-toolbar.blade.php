{{--
    The cross-module seam .claude/rules/cross-module.md documents:
    Modules\Employee's schedule show page renders this published
    component and posts to this module's published push routes — it
    never touches a WorkHours model, service, or policy directly.

    `active` is the caller's own can('manage-work-hours') && published
    check, computed once in the Employee view — when false, this is a
    pure pass-through (no x-data, no sticky bar, no modal) so the
    caller can always wrap its table in this component unconditionally
    without duplicating the whole table's markup for the "not allowed
    to push" case.
--}}
@props(['scheduleId', 'active' => false, 'canOverride' => false])
@if (! $active)
    {{ $slot }}
@else
    <div
        x-data="workHoursPushToolbar({
            scheduleId: {{ (int) $scheduleId }},
            previewUrl: @js(route('work-hours.push.preview')),
            applyUrl: @js(route('work-hours.push.apply')),
            canOverride: {{ $canOverride ? 'true' : 'false' }},
            csrfToken: @js(csrf_token()),
        })"
    >
        {{ $slot }}

        {{-- Sticky action bar — pinned to the page, not the table's own
             scroll region, so it stays visible while the table scrolls
             horizontally and never overlaps the frozen employee column
             (.claude/rules/tables.md). --}}
        <div
            x-show="count > 0"
            x-transition
            x-cloak
            class="sticky bottom-4 z-30 mt-4 flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-lg"
        >
            <span class="text-sm font-medium text-gray-700" x-text="count + ' selected'"></span>
            <x-button type="button" @click="$dispatch('open-modal', 'work-hours-push-confirm'); openConfirm()" x-bind:disabled="loading">
                <span x-show="!loading">Add to Work Hours</span>
                <span x-show="loading" x-cloak>Loading…</span>
            </x-button>
        </div>

        <x-modal name="work-hours-push-confirm" title="Push to Work Hours">
            <template x-if="error">
                <p class="mb-3 text-sm text-red-600" x-text="error"></p>
            </template>

            <template x-if="resultSummary">
                <div>
                    <div class="mb-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-800" x-text="resultSummary"></div>
                    <div class="flex justify-end">
                        <x-button type="button" variant="secondary" @click="$dispatch('close-modal')">Close</x-button>
                    </div>
                </div>
            </template>

            <template x-if="!resultSummary && !error">
                <div class="space-y-4">
                    <div x-show="groupedPlan('create').length > 0">
                        <h3 class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-500">Will be created</h3>
                        <ul class="space-y-1 text-sm">
                            <template x-for="entry in groupedPlan('create')" :key="entry.user_id + entry.date">
                                <li class="flex items-center justify-between gap-3">
                                    <span x-text="entry.employee_name + ' — ' + entry.date"></span>
                                    <span class="font-medium text-gray-900" x-text="entry.incoming_label"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div x-show="groupedPlan('update').length > 0">
                        <h3 class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-500">Will be updated</h3>
                        <ul class="space-y-1 text-sm">
                            <template x-for="entry in groupedPlan('update')" :key="entry.user_id + entry.date">
                                <li class="flex items-center justify-between gap-3">
                                    <span x-text="entry.employee_name + ' — ' + entry.date"></span>
                                    <span class="font-medium text-gray-900">
                                        <span class="text-gray-400" x-text="entry.existing_label"></span>
                                        →
                                        <span x-text="entry.incoming_label"></span>
                                    </span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div x-show="groupedPlan('unchanged').length > 0">
                        <h3 class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-500">Already up to date</h3>
                        <p class="text-sm text-gray-500" x-text="groupedPlan('unchanged').length + ' row(s) — nothing to write.'"></p>
                    </div>

                    {{-- Off by default, visible only to a viewer who
                         passes 'override-work-hours' — canOverride is
                         resolved server-side, once, by the Employee
                         view's own can() check that gated $active. --}}
                    <div x-show="groupedPlan('skipped_adjusted').length > 0">
                        <h3 class="mb-1 text-xs font-semibold uppercase tracking-wide text-amber-700">Skipped — hand-adjusted</h3>
                        <ul class="space-y-1 text-sm">
                            <template x-for="entry in groupedPlan('skipped_adjusted')" :key="entry.user_id + entry.date">
                                <li class="flex items-center justify-between gap-3">
                                    <span x-text="entry.employee_name + ' — ' + entry.date"></span>
                                    <span class="text-gray-500" x-text="'currently ' + entry.existing_label"></span>
                                </li>
                            </template>
                        </ul>

                        <template x-if="canOverride">
                            <label class="mt-2 flex items-center gap-2 text-sm text-gray-700">
                                {{-- check-conventions-ignore: an Alpine-bound toggle read via JS and posted as JSON, not a submitted <form> field — x-form.checkbox's label/old()/hidden-false wiring is for a real form submission, which this isn't. --}}
                                <input type="checkbox" x-model="overrideAdjusted" class="h-4 w-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900">
                                Include these anyway (overwrites the hand-adjusted value)
                            </label>
                        </template>
                    </div>

                    <details x-show="groupedPlan('skipped_no_shifts').length + groupedPlan('skipped_future').length > 0" class="text-sm text-gray-500">
                        <summary class="cursor-pointer select-none">Also skipped (no shifts / future date)</summary>
                        <ul class="mt-2 space-y-1">
                            <template x-for="entry in groupedPlan('skipped_no_shifts').concat(groupedPlan('skipped_future'))" :key="entry.user_id + entry.date">
                                <li x-text="entry.employee_name + ' — ' + entry.date + ' (' + entry.outcome_label + ')'"></li>
                            </template>
                        </ul>
                    </details>

                    <div class="flex justify-end gap-3 pt-2">
                        <x-button type="button" variant="secondary" @click="$dispatch('close-modal')">Cancel</x-button>
                        <x-button type="button" @click="confirmPush()" x-bind:disabled="loading">
                            <span x-show="!loading">Confirm</span>
                            <span x-show="loading" x-cloak>Pushing…</span>
                        </x-button>
                    </div>
                </div>
            </template>
        </x-modal>
    </div>
@endif
