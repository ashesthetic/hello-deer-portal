<?php

declare(strict_types=1);

namespace Modules\WorkHours\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Core\Http\Controllers\Controller;
use Modules\Core\ValueObjects\Duration;
use Modules\WorkHours\DTOs\WorkHoursPushPlanEntry;
use Modules\WorkHours\Exceptions\WorkHoursPushException;
use Modules\WorkHours\Http\Requests\ApplyWorkHoursPushRequest;
use Modules\WorkHours\Http\Requests\PreviewWorkHoursPushRequest;
use Modules\WorkHours\Services\WorkHoursPushService;

/**
 * JSON, not a redirect — Phase 3's confirmation screen is a client-side
 * preview-then-confirm flow against these two endpoints, not a page
 * navigation. Both actions gate on the plain 'manage-work-hours'
 * ability (no specific WorkHour record — a push touches many rows at
 * once, so there's nothing for a Policy method to receive as its
 * subject).
 */
final class WorkHoursPushController extends Controller
{
    public function __construct(
        private readonly WorkHoursPushService $pushService,
    ) {}

    public function preview(PreviewWorkHoursPushRequest $request): JsonResponse
    {
        $this->authorize('manage-work-hours');

        try {
            $plan = $this->pushService->preview($request->integer('schedule_id'), $request->pairs());
        } catch (WorkHoursPushException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'plan' => array_map($this->serializeEntry(...), $plan),
        ]);
    }

    public function apply(ApplyWorkHoursPushRequest $request): JsonResponse
    {
        $this->authorize('manage-work-hours');

        // The UI is only ever supposed to show the "include hand-
        // adjusted rows anyway" toggle to someone who can use it — this
        // is the server-side half of that, not a redundant re-check:
        // a crafted request from anyone else silently downgrades to
        // false rather than honouring the flag.
        $overrideAdjusted = $request->boolean('override_adjusted')
            && ($request->user()?->can('override-work-hours') ?? false);

        try {
            $result = $this->pushService->apply($request->integer('schedule_id'), $request->pairs(), $overrideAdjusted);
        } catch (WorkHoursPushException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'counts' => $result->counts,
            'override_used' => $result->overrideUsed,
            'summary' => $result->summary(),
        ]);
    }

    /**
     * Pre-formatted duration strings ("8h 30m"), not just raw minutes —
     * Duration::format() is the one function that ever produces that
     * string (.claude/rules/quantities.md); the confirmation modal
     * displays these directly rather than re-deriving hours:minutes in
     * JS.
     *
     * @return array<string, mixed>
     */
    private function serializeEntry(WorkHoursPushPlanEntry $entry): array
    {
        return [
            'user_id' => $entry->userId,
            'employee_name' => $entry->employeeName,
            'date' => $entry->date,
            'outcome' => $entry->outcome->value,
            'outcome_label' => $entry->outcome->label(),
            'existing_minutes' => $entry->existingMinutes,
            'existing_label' => $entry->existingMinutes !== null ? Duration::fromMinutes($entry->existingMinutes)->format() : null,
            'incoming_minutes' => $entry->incomingMinutes,
            'incoming_label' => $entry->incomingMinutes !== null ? Duration::fromMinutes($entry->incomingMinutes)->format() : null,
        ];
    }
}
