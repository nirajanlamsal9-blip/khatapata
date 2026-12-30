<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    private const POLICY = "default-src 'none'; script-src 'self'; style-src 'self'; font-src 'self'; img-src 'self' data: blob:; connect-src 'self'; manifest-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        header_remove('X-Powered-By');
        $headers = $response->headers;
        // "npm run dev" serves scripts from another address, so the policy waits for the built files.
        if (! $headers->has('Content-Security-Policy') && ! Vite::isRunningHot() && ! config('app.debug')) {
            $headers->set('Content-Security-Policy', self::POLICY);
        }
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'same-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=63072000; includeSubDomains');
        }
        if (! $headers->has('Cache-Control') || str_contains($headers->get('Cache-Control'), 'no-cache')) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
