<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\View;

/**
 * A visual catalogue of every x-form.* field component in every state
 * (empty/filled/error/disabled/readonly) — a manual build/QA tool, not a
 * generator. Local-only: see CoreServiceProvider::registerDevRoutes(),
 * which skips registering routes/dev.php entirely outside
 * app()->environment('local').
 */
final class ComponentGalleryController extends Controller
{
    public function __invoke(): View
    {
        // Fakes a validation-error state for the gallery's "error" demos
        // without a real failed submission — every $errors->has('demo_*')
        // check below comes from this bag, nothing else on the page ever
        // submits anywhere.
        $errors = (new ViewErrorBag)->put('default', new MessageBag([
            'demo_input' => ['This field has an error.'],
            'demo_textarea' => ['This field has an error.'],
            'demo_select' => ['Please choose an option.'],
            'demo_multiselect' => ['Please choose at least one option.'],
            'demo_date' => ['This date is invalid.'],
            'demo_money' => ['This amount is invalid.'],
            'demo_percentage' => ['This percentage is invalid.'],
            'demo_file' => ['This file is too large.'],
            'demo_time' => ['The time is invalid.'],
        ]));

        return view('core::dev.components', ['errors' => $errors]);
    }
}
