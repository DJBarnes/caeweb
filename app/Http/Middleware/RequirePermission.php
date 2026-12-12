<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only lets in users who have the given permission flag (see User).
 * Pages send everyone else to the home page; the JSON APIs answer 403.
 */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (! $request->user()?->hasPermission($permission)) {
            abort_if($request->is('*api/*') || $request->expectsJson(), 403, 'You do not have permission to do that.');

            return redirect('/');
        }

        return $next($request);
    }
}
