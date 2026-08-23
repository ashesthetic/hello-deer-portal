<?php

declare(strict_types=1);

namespace Modules\Demo\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Core\Http\Controllers\Controller;
use Modules\Demo\Models\DemoExpense;

/**
 * The "prove it" model's controller — deliberately minimal (index,
 * delete-with-reason, restore only, no create/edit UI) since its only job
 * is demonstrating the soft-delete system end to end. See
 * .claude/rules/soft-deletes.md.
 */
final class DemoExpenseController extends Controller
{
    /**
     * withDeletedIfRequested() is the ONLY place this controller
     * consults the visibility flag — an aggregate/report query never
     * would, and would be unaffected by the flag as a result.
     */
    public function index(): View
    {
        $this->authorize('viewAny', DemoExpense::class);

        return view('demo::expenses.index', [
            'expenses' => DemoExpense::query()->withDeletedIfRequested()->latest()->paginate(15),
        ]);
    }

    public function destroy(Request $request, DemoExpense $demoExpense): RedirectResponse
    {
        $this->authorize('delete', $demoExpense);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $demoExpense->deleteWithReason($validated['reason']);

        return redirect()->route('demo.expenses.index')->with('success', 'Expense deleted.');
    }

    /**
     * Always resolves against withTrashed() directly, not
     * withDeletedIfRequested() — restoring a record is its own explicit,
     * ability-gated action, independent of whether the browsing flag
     * happens to be active for this particular request.
     */
    public function restore(int $demoExpense): RedirectResponse
    {
        $expense = DemoExpense::query()->withTrashed()->findOrFail($demoExpense);

        $this->authorize('restore', $expense);

        $expense->restore();

        return redirect()->route('demo.expenses.index')->with('success', 'Expense restored.');
    }
}
