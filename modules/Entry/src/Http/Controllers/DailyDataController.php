<?php

declare(strict_types=1);

namespace Modules\Entry\Http\Controllers;

use Illuminate\Contracts\View\View;
use Modules\Core\Http\Controllers\Controller;

final class DailyDataController extends Controller
{
    public function index(): View
    {
        $this->authorize('view-daily-entry');

        return view('entry::daily-data');
    }
}
