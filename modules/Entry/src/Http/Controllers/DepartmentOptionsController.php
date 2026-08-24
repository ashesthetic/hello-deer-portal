<?php

declare(strict_types=1);

namespace Modules\Entry\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Core\Http\Controllers\Controller;
use Modules\Entry\Contracts\DepartmentRepositoryContract;

/**
 * Options source for a departments <x-form.multiselect> (the Sections
 * screen's department assignment field, Phase 3) — gated on
 * manage-sections, the same ability that screen will require, ahead of
 * that screen existing yet. No CRUD controller exists for
 * pb_departments anywhere in this app, this endpoint included — it
 * only ever reads. See docs/external-tables.md.
 */
final class DepartmentOptionsController extends Controller
{
    public function __construct(private readonly DepartmentRepositoryContract $departments) {}

    public function __invoke(): JsonResponse
    {
        $this->authorize('manage-sections');

        return response()->json($this->departments->options());
    }
}
