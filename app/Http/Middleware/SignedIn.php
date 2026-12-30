<?php

namespace App\Http\Middleware;

use App\Exceptions\Bad;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SignedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            return $next($request);
        }
        if (! $request->header('X-Inertia') && $request->expectsJson()) {
            throw new Bad('Please log in', 401);
        }

        return redirect()->guest('/login');
    }
}
