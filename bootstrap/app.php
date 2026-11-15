<?php

use App\Http\Middleware\HandleRedirects;
use App\Http\Middleware\SecurityHeaders;
use App\Services\Seo\NotFoundLogger;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 15.1 security headers on every response (public CSP, admin DENY), track E.
        $middleware->append(SecurityHeaders::class);
        // 10.4 redirect manager, before routing (track D).
        $middleware->prepend(HandleRedirects::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 10.4 LogNotFound (track H): log public GET 404s after the response; returns null, so the normal 404 page renders.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            NotFoundLogger::capture($request);

            return null;
        });
    })->create();
