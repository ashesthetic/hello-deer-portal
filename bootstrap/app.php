<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Modules\Core\Http\Middleware\ResolveDeletedRecordsVisibility;
use Modules\Core\Http\Middleware\StampCorrelationId;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Deliberate exception to "adding a module never touches a core
        // file" (that rule is about module *addition*, not Core's own
        // infra): correlation-ID stamping has to run before every
        // module's own web+auth route group — including Core's own
        // unauthenticated login/logout routes — and no per-module hook
        // reaches that early. One-time, permanent line, same spirit as
        // docs/adr/0002-module-autoloading.md's one composer.json line.
        // See .claude/rules/auditing.md.
        $middleware->append(StampCorrelationId::class);

        // Same exception as above — must run right after
        // StampCorrelationId::class, since the activation audit row this
        // middleware writes needs a correlation_id already stamped. See
        // .claude/rules/soft-deletes.md.
        $middleware->append(ResolveDeletedRecordsVisibility::class);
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
