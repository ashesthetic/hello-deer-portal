<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Audit;
use Modules\Core\Support\AppDate;

/**
 * The global audit browser — every audit row app-wide, filterable by
 * user, date range, record type, event, and tier. Hosted inside Core
 * (not a "Tools" module — CLAUDE.md bans scaffolding a stub module ahead
 * of need) at /audit-log, gated by the 'view-audit-log' ability
 * (Admin+). See modules/Core/routes/audit.php.
 */
final class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        // Gated at the route level (->middleware('can:view-audit-log') in
        // modules/Core/routes/audit.php) — this isn't a per-record policy
        // check, just a role floor, so the route-middleware form
        // .claude/rules/authorization.md recommends applies here rather
        // than a controller-level $this->authorize() call.
        $query = Audit::query()->orderByDesc('id');

        if ($userId = $request->integer('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($subjectType = $request->string('subject_type')->toString()) {
            $query->where('subject_type', $subjectType);
        }

        if ($event = $request->string('event')->toString()) {
            $query->where('event', $event);
        }

        if ($tier = $request->string('tier')->toString()) {
            $query->where('tier', $tier);
        }

        if ($from = $request->string('from')->toString()) {
            $query->where('created_at', '>=', AppDate::parse($from));
        }

        if ($to = $request->string('to')->toString()) {
            // Half-open range, per .claude/rules/datetime.md: AppDate::parse()
            // treats the input as Alberta-local midnight on that date and
            // returns the equivalent UTC instant — ->addDay() on that
            // result stays in the same (correct) instant, unlike calling
            // ->endOfDay() directly on it, which would compute the end of
            // the *UTC* calendar day instead of the Alberta one.
            $query->where('created_at', '<', AppDate::parse($to)->addDay());
        }

        /** @var LengthAwarePaginator $audits */
        $audits = $query->paginate(25)->withQueryString();

        return view('core::audit-log.index', [
            'audits' => $audits,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'subjectTypes' => Audit::query()->distinct()->orderBy('subject_type')->pluck('subject_type'),
            'events' => Audit::query()->distinct()->orderBy('event')->pluck('event'),
            'tiers' => AuditTier::cases(),
        ]);
    }
}
