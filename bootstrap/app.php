<?php

use App\Exceptions\Bad;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SiteRules;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        using: function () {
            Route::pattern('id', '[1-9][0-9]{0,14}');
            Route::pattern('co', '[1-9][0-9]{0,14}');
            Route::middleware('web')->prefix('api')->group(base_path('routes/actions.php'));
            Route::middleware('web')->group(base_path('routes/web.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trimStrings(except: ['password', 'new_password']);
        $middleware->web(append: ['throttle:everyone', SiteRules::class, HandleInertiaRequests::class], prepend: [SecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Words for the person instead of an error page. While APP_DEBUG is on, faults of the app itself show in full.
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($e instanceof Bad) {
                return null;
            }
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            if ($status >= 500 && config('app.debug')) {
                return null;
            }

            return (new Bad(match (true) {
                $status === 404 || $status === 405 => 'Not found',
                $status === 419 => 'This page was open for too long. Reload it and try again',
                $status === 413 => 'That is too large to upload',
                $status === 429 => 'Too many requests. Wait a minute',
                $status < 500 => 'That request could not be read',
                default => 'Something went wrong on our side. Nothing was saved',
            }, $status === 405 ? 404 : $status))->render($request);
        });
    })->create();
