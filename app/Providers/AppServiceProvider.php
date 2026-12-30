<?php

namespace App\Providers;

use App\Exceptions\Bad;
use App\Support\Ctx;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Ctx::class, fn () => new Ctx); // InCompany puts the real one here
    }

    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // So that login limits see the visitor's real address, not the proxy's.
        if ($proxies = config('khata.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // The books are nobody else's business on a shared machine.
        Event::listen(MigrationsEnded::class, function () {
            $file = config('database.connections.sqlite.database');
            is_file($file) && @chmod($file, 0660);
        });

        if (config('khata.auto_backup') && ! $this->app->runningInConsole()) {
            $this->app->terminating(function () {
                try {
                    if (Cache::add('backup-made', 1, now()->addDay())) {
                        Artisan::call('khata:backup');
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            });
        }

        $stop = fn (string $why) => fn () => throw new Bad($why, 429);
        RateLimiter::for('everyone', fn (Request $r) => Limit::perMinute(config('khata.requests_per_minute'))->by($r->ip())->response($stop('Too many requests. Wait a minute')));
        RateLimiter::for('questions', fn (Request $r) => Limit::perMinutes(10, 25)->by('q'.$r->ip())->response($stop('That is a lot of questions. Wait ten minutes and ask again')));

        // name => tries, minutes, and whether they are counted for the person instead of the address
        foreach (['login' => [30, 15], 'signup' => [10, 60], 'links' => [30, 15], 'otp' => [40, 15], 'google' => [40, 15], 'confirm' => [20, 15, true], 'join' => [15, 60, true]] as $name => $rule) {
            RateLimiter::for($name, fn (Request $r) => Limit::perMinutes($rule[1], $rule[0])->by($name.(isset($rule[2]) ? $r->user()?->id : $r->ip()))->response($stop("Too many tries. Wait $rule[1] minutes and try again")));
        }
    }
}
