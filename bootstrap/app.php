<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Core owns the error pages (modules/Core/resources/views/errors/),
        // namespaced as core::errors.{status} — Laravel's default error
        // view resolution only looks in the root resources/views/errors,
        // so this is the one hook point needed to redirect it there.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request): Response {
            $view = "core::errors.{$response->getStatusCode()}";

            if (! $request->expectsJson() && view()->exists($view)) {
                return response()->view($view, [], $response->getStatusCode());
            }

            return $response;
        });
    })->create();
