<?php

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
        // Hosting platforms such as Vercel terminate HTTPS at their proxy.
        if (env('TRUST_PROXIES')) {
            $middleware->trustProxies(at: env('TRUST_PROXIES'));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($response->getStatusCode() !== 419 || $request->expectsJson()) {
                return $response;
            }

            $returnTo = $request->routeIs('kiosk.*') ? 'kiosk' : ($request->user() ? 'home' : 'login');

            return to_route($returnTo, status: 303)
                ->with('failure', 'Your session expired. Open the form and try again.');
        });
    })->create();
