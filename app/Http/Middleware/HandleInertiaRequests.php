<?php

namespace App\Http\Middleware;

use App\Services\Me;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** What every page gets: who is signed in, with their companies, and which company is open. */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'me' => fn () => app(Me::class)->show($request->user()),
            'company_id' => fn () => $request->session()->get('company'),
        ];
    }
}
