<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| This file stays a one-line redirect and nothing else — every real route
| lives in a module's own routes/web.php (or Core's routes/auth.php for
| the unauthenticated login flow). Adding a module never means adding a
| route here.
|
*/

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));
