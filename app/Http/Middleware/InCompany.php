<?php

namespace App\Http\Middleware;

use App\Exceptions\Bad;
use App\Support\Access;
use App\Support\Ctx;
use App\Support\Db;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ties a request to one company the signed-in person belongs to. The address names it under /api/c/{co}; the
 * screens use the company that was opened last. Everything behind this finds it in Ctx.
 */
class InCompany
{
    public function handle(Request $request, Closure $next): Response
    {
        $uid = $request->user()->id;
        $sql = 'SELECT m.company_id co, m.role, c.suspended, c.report_rights FROM memberships m JOIN companies c ON c.id=m.company_id WHERE m.user_id=?';
        if ($request->route()->hasParameter('co')) {
            $m = Db::one("$sql AND m.company_id=?", $uid, (int) $request->route('co')) ?? throw new Bad('Not found', 404);
            $request->route()->forgetParameter('co');
        } else {
            $m = Db::one("$sql ORDER BY m.company_id=? DESC, c.name LIMIT 1", $uid, (int) $request->session()->get('company'));
            if (! $m) {
                return redirect('/organizations');
            }
            $request->session()->put('company', $m['co']);
            if (! $request->inertia() && ! $request->expectsJson()) {
                $request->session()->forget('period'); // a refresh brings the reports back to this fiscal year
            }
        }
        if ($m['suspended'] && ! $request->isMethodSafe()) {
            throw new Bad('This company is paused. Contact support to continue', 402);
        }
        app()->instance(Ctx::class, new Ctx($m['co'], $uid, $request->ip(), $m['role'], Access::reportsFor($m['role'], $m['report_rights'])));

        return $next($request);
    }
}
