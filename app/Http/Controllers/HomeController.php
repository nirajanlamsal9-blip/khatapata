<?php

namespace App\Http\Controllers;

use App\Exceptions\Bad;
use App\Http\Controllers\Books\ReportController;
use App\Http\Middleware\InCompany;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** One address, two pages: the landing page for visitors, Home for people who are signed in. */
class HomeController extends Controller
{
    public function __invoke(Request $request, InCompany $company): Response
    {
        if (! $request->user()) {
            return Inertia::render('public/Landing')->toResponse($request);
        }

        return $company->handle($request, fn () => app()->call([app(ReportController::class), 'home'])->toResponse($request));
    }

    /** Any address that is not in the lists of routes. */
    public function nothing(Request $request): Response
    {
        return $request->is('api/*') ? throw new Bad('Not found', 404) : Inertia::render('NotFound')->toResponse($request)->setStatusCode(404);
    }
}
