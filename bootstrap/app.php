<?php

use App\Http\Middleware\RequirePermission;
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
        // nginx in front of the app terminates HTTPS.
        $middleware->trustProxies(at: '*');

        // permission:acc_inv lets in users with that permission (see User).
        $middleware->alias(['permission' => RequirePermission::class]);

        // Logged-in users who open the login page go to the home page.
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The JavaScript apps call URLs containing /api/ and expect JSON.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('*api/*') || $request->expectsJson(),
        );
    })->create();
