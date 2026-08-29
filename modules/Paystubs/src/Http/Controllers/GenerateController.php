<?php

declare(strict_types=1);

namespace Modules\Paystubs\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Core\Http\Controllers\Controller;
use Modules\Paystubs\Exceptions\MissingRateTableException;
use Modules\Paystubs\Models\Paystub;
use Modules\Paystubs\Services\PaystubGenerationService;

/**
 * The three-page generate flow (docs/payroll/phase-1-plan.md / Phase 6
 * brief): pending pay dates -> preview (nothing persisted) -> confirm
 * (one transaction). Every action gates on the plain 'paystubs.generate'
 * ability — no per-record Policy, the same reasoning
 * WorkHoursPushController gives for its own plain-ability gate (a
 * generation run touches many rows at once, nothing for a Policy
 * method to receive as its subject).
 */
final class GenerateController extends Controller
{
    public function __construct(
        private readonly PaystubGenerationService $service,
    ) {}

    public function index(): View
    {
        $this->authorize('paystubs.generate');

        return view('paystubs::generate.index', [
            'pendingPayDates' => $this->service->pendingPayDates(),
        ]);
    }

    public function preview(string $payDate): View|RedirectResponse
    {
        $this->authorize('paystubs.generate');

        try {
            $preview = $this->service->preview(CarbonImmutable::parse($payDate));
        } catch (MissingRateTableException $exception) {
            return redirect()->route('paystubs.generate.index')->with('error', $exception->getMessage());
        }

        return view('paystubs::generate.preview', ['preview' => $preview]);
    }

    public function confirm(string $payDate): RedirectResponse
    {
        $this->authorize('paystubs.generate');

        try {
            $created = $this->service->confirm(CarbonImmutable::parse($payDate));
        } catch (MissingRateTableException $exception) {
            return redirect()->route('paystubs.generate.index')->with('error', $exception->getMessage());
        }

        if ($created === []) {
            return redirect()->route('paystubs.generate.index')
                ->with('error', 'Nothing to generate for that pay date — every eligible employee was already generated or excluded.');
        }

        return redirect()->route('paystubs.generate.result', ['payDate' => $payDate])
            ->with('success', count($created).' paystub(s) generated.');
    }

    public function result(string $payDate): View
    {
        $this->authorize('paystubs.generate');

        $paystubs = Paystub::query()
            ->where('pay_date', $payDate)
            ->with('user')
            ->orderBy('employee_display_name_snapshot')
            ->get();

        return view('paystubs::generate.result', [
            'payDate' => CarbonImmutable::parse($payDate),
            'paystubs' => $paystubs,
        ]);
    }
}
