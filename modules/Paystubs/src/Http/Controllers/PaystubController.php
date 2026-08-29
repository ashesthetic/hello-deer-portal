<?php

declare(strict_types=1);

namespace Modules\Paystubs\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Core\Http\Controllers\Controller;
use Modules\Paystubs\Models\Paystub;
use Modules\Users\Contracts\ActiveEmployeeReader;
use Modules\Users\Contracts\MaskedSinReader;

/**
 * All Paystubs — list with filters, the printable paystub document
 * itself, and void (docs/payroll/phase-1-plan.md decisions 1 and 3).
 * No per-record Policy: paystubs.view/paystubs.void are flat Admin-floor
 * abilities with no record-level nuance beyond BelongsToStore's own
 * store scoping, the same reasoning WorkHoursPushController gives for
 * its own plain-ability gates.
 */
final class PaystubController extends Controller
{
    public function __construct(
        private readonly ActiveEmployeeReader $activeEmployees,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('paystubs.view');

        $query = Paystub::query()->with('user')->withDeletedIfRequested();

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('pay_date')) {
            $query->where('pay_date', $request->string('pay_date'));
        }

        if ($request->filled('tax_year')) {
            $query->where('tax_year', $request->integer('tax_year'));
        }

        $paystubs = $query->orderByDesc('pay_date')->orderBy('employee_display_name_snapshot')->paginate(25)->withQueryString();

        $taxYears = Paystub::query()->select('tax_year')->distinct()->orderByDesc('tax_year')->pluck('tax_year');

        return view('paystubs::index', [
            'paystubs' => $paystubs,
            'employees' => $this->activeEmployees->active(),
            'taxYears' => $taxYears,
            'filters' => $request->only(['user_id', 'pay_date', 'tax_year']),
        ]);
    }

    public function show(int $paystub, MaskedSinReader $sin): View
    {
        $this->authorize('paystubs.view');

        // withTrashed(), not withDeletedIfRequested() — a specific
        // already-known paystub id is always viewable directly
        // (voiding it doesn't erase the financial record, and the
        // reissue-link cross-navigation below depends on being able to
        // open a voided original from its replacement's own page and
        // vice versa). The visibility-flag gate is for exposing
        // *multiple* trashed records in a list/report; this is a
        // single specific record someone already has the id for — the
        // same distinction .claude/rules/soft-deletes.md's own
        // restore() precedent draws.
        $paystub = Paystub::withTrashed()->with(['user', 'store', 'generator', 'reissueOf', 'reissuedBy'])->findOrFail($paystub);

        return view('paystubs::show', [
            'paystub' => $paystub,
            'maskedSin' => $sin->maskedSinFor($paystub->user_id),
        ]);
    }

    public function void(Request $request, int $paystub): RedirectResponse
    {
        $this->authorize('paystubs.void');

        $paystub = Paystub::query()->findOrFail($paystub);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $paystub->deleteWithReason($validated['reason']);

        return redirect()->route('paystubs.show', ['paystub' => $paystub->id])
            ->with('success', 'Paystub voided. Generate a replacement from the Generate Paystubs page — it will be linked back to this one automatically.');
    }
}
