<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Str;
use Modules\Core\Models\Audit;
use Modules\Core\Support\AuditValueResolver;

/**
 * JSON endpoint <x-audit-history> fetches from — one subject's audit
 * rows, reverse-chronological, grouped by correlation_id (per group:
 * actor, relative-time-ready timestamp, a summary line, and field-level
 * entries already resolved to display strings via AuditValueResolver).
 * Cursor-paginated on Audit id, not offset — correlation groups don't
 * map to a fixed page size. Gated by 'view-audit-history' at the route
 * level (see modules/Core/routes/audit.php).
 *
 * with_correlated=1 broadens the query to every audit row (any
 * subject_type) sharing a correlation_id with one of the given
 * subject's own rows — see <x-audit-history>'s own with-correlated prop
 * docblock. A two-step query (find this subject's correlation_ids, then
 * fetch everything sharing them) rather than a join, since Audit is
 * polymorphic and a child row's own subject_id has no column pointing
 * back to its parent.
 */
final class AuditHistoryController extends Controller
{
    private const GROUPS_PER_PAGE = 20;

    private const ROW_FETCH_LIMIT = 300;

    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject_type' => ['required', 'string'],
            'subject_id' => ['required', 'integer'],
            'before' => ['nullable', 'integer'],
            'with_correlated' => ['nullable', 'boolean'],
        ]);

        if ($validated['with_correlated'] ?? false) {
            $correlationIds = Audit::query()
                ->where('subject_type', $validated['subject_type'])
                ->where('subject_id', $validated['subject_id'])
                ->pluck('correlation_id')
                ->unique();

            $query = Audit::query()->whereIn('correlation_id', $correlationIds)->orderByDesc('id');
        } else {
            $query = Audit::query()
                ->where('subject_type', $validated['subject_type'])
                ->where('subject_id', $validated['subject_id'])
                ->orderByDesc('id');
        }

        if (! empty($validated['before'])) {
            $query->where('id', '<', $validated['before']);
        }

        /** @var Collection<int, Audit> $rows */
        $rows = $query->limit(self::ROW_FETCH_LIMIT)->get();

        /** @var BaseCollection<array-key, Collection<int, Audit>> $allGroups */
        $allGroups = $rows->groupBy('correlation_id', preserveKeys: false);
        $page = $allGroups->take(self::GROUPS_PER_PAGE);
        $hasMore = $allGroups->count() > self::GROUPS_PER_PAGE || $rows->count() >= self::ROW_FETCH_LIMIT;

        return response()->json([
            'groups' => $page->map(fn (Collection $group): array => $this->formatGroup($group))->values(),
            'next_cursor' => $hasMore ? $page->last()?->min('id') : null,
        ]);
    }

    /**
     * @param  Collection<int, Audit>  $rows
     * @return array<string, mixed>
     */
    private function formatGroup(Collection $rows): array
    {
        /** @var Audit $first */
        $first = $rows->first();

        return [
            'correlation_id' => $first->correlation_id,
            'actor' => [
                'name' => $first->user_name,
                'role' => $first->user_role,
            ],
            'source' => $first->source,
            'occurred_at' => $first->created_at?->toIso8601String(),
            'summary' => $this->summarize($rows),
            'entries' => $rows->flatMap(fn (Audit $row) => $this->formatEntries($row))->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, Audit>  $rows
     * @return array<int, string>
     */
    private function summarize(Collection $rows): array
    {
        return $rows->map(function (Audit $row): string {
            $fieldCount = $row->changes !== null ? count($row->changes) : 0;

            return match ($row->event) {
                'created' => 'Created',
                'deleted' => 'Deleted (soft)',
                'force_deleted' => 'Permanently deleted',
                'restored' => 'Restored',
                'updated' => $fieldCount === 1 ? '1 field changed' : "{$fieldCount} fields changed",
                default => ucfirst(str_replace('_', ' ', $row->event)),
            };
        })->values()->all();
    }

    /**
     * Long values come back both truncated (`old`/`new`, what renders by
     * default) and in full (`old_full`/`new_full`, shown on expand) — the
     * "expander" itself is Alpine state in <x-audit-history>, since these
     * entries are fetched and rendered client-side, not through a
     * server-rendered Blade component.
     *
     * @return array<int, array<string, mixed>>
     */
    private function formatEntries(Audit $row): array
    {
        if ($row->changes === null) {
            return [];
        }

        $threshold = (int) config('audit.long_text_threshold', 140);
        $entries = [];

        foreach ($row->changes as $column => $diff) {
            $old = AuditValueResolver::resolve($row->subject_type, (string) $column, $diff['old'] ?? null);
            $new = AuditValueResolver::resolve($row->subject_type, (string) $column, $diff['new'] ?? null);

            $entries[] = [
                'column' => $column,
                'label' => ucwords(str_replace('_', ' ', (string) $column)),
                'old' => Str::limit($old, $threshold),
                'old_full' => $old,
                'new' => Str::limit($new, $threshold),
                'new_full' => $new,
            ];
        }

        return $entries;
    }
}
