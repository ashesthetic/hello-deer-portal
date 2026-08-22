<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Demo\Http\Controllers\DemoItemController;

/*
|--------------------------------------------------------------------------
| Demo Web Routes
|--------------------------------------------------------------------------
|
| Registered by DemoServiceProvider with web + auth middleware and a
| "demo" URL/route-name prefix already applied — this file is just a
| plain resource route, the pattern every future module follows.
|
*/

Route::resource('items', DemoItemController::class)
    ->except(['show'])
    ->parameters(['items' => 'demoItem']);
