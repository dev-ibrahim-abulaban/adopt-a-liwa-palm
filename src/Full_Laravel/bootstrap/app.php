<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The Filament panel has its own sign-in; the dashboard signs in at /{locale}/login.
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin', 'admin/*')) {
                return '/admin/login';
            }
            $locale = in_array($request->segment(1), ['en', 'ar'], true) ? $request->segment(1) : 'en';

            return "/{$locale}/login";
        });
        $middleware->redirectUsersTo(function (Request $request) {
            $locale = in_array($request->segment(1), ['en', 'ar'], true) ? $request->segment(1) : 'en';

            return "/{$locale}/dashboard";
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
