<?php

namespace App\Http\Middleware;

use App\Exceptions\Bad;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The super admin runs Khatapataapp as a service. Everyone else is told there is nothing here. */
class PlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        return $request->user()?->is_platform_admin ? $next($request) : throw new Bad('Not found', 404);
    }
}
