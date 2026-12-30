<?php

namespace App\Http\Middleware;

use App\Exceptions\Bad;
use App\Support\Site;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Rules for every request, before anything else looks at it. */
class SiteRules
{
    private const LONGEST_LOGIN = 14 * 86400;

    /** What the look-only demo login may still send: logging out, and the pages that work without a login. */
    private const DEMO_MAY = '#^api/(assistant|auth/(logout|demo|google/code|login|signup|otp|otp/resend|forgot|reset|invite|invite/accept))$#';

    public function handle(Request $request, Closure $next): Response
    {
        // www and plain addresses are one site: the cookies and links belong to the address in the settings.
        $home = parse_url(Site::origin(), PHP_URL_HOST);
        $twin = str_starts_with($home, 'www.') ? substr($home, 4) : "www.$home";
        if ($request->isMethodSafe() && $request->getHost() === $twin) {
            return redirect(Site::origin().$request->getRequestUri(), 301);
        }

        // The login cookie only travels over https. A proxy that says the visitor already uses it is believed, or the two would send each other round.
        if (app()->isProduction() && $request->isMethodSafe() && ! $request->isSecure() && str_starts_with(Site::origin(), 'https://') && $request->header('X-Forwarded-Proto') !== 'https') {
            return redirect(Site::origin().$request->getRequestUri(), 301);
        }

        // A login ends after 14 days, however busy it is. SESSION_LIFETIME ends the idle ones.
        if (Auth::check() && $request->session()->get('started_at', 0) < time() - self::LONGEST_LOGIN) {
            Auth::logout();
            $request->session()->invalidate();
        }

        $user = $request->user();
        if ($user && ! $user->is_platform_admin && $user->email_verified && config('khata.super_admin') === strtolower($user->email)) {
            $user->update(['is_platform_admin' => 1]);
        }
        if ($user?->isDemo() && ! $request->isMethodSafe() && ! preg_match(self::DEMO_MAY, $request->path())) {
            throw new Bad('This is a demo to look around in, so nothing can be saved. Create your own account to try it for real', 403);
        }

        return $next($request);
    }
}
