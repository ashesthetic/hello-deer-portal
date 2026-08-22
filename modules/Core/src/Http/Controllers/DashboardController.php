<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers;

use Illuminate\View\View;

/**
 * Placeholder landing page after login. Real modules will eventually
 * want their own dashboard widgets; nothing here for them to depend on
 * yet, deliberately — this is just enough for the auth flow to have
 * somewhere to land.
 */
final class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('core::dashboard');
    }
}
