<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Every module controller extends this instead of a framework class
 * directly, so shared controller conventions (authorization helpers,
 * response helpers, ...) have exactly one place to live as they emerge.
 */
abstract class Controller
{
    use AuthorizesRequests;
}
