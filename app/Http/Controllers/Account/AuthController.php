<?php

namespace App\Http\Controllers\Account;

use App\Exceptions\Bad;
use App\Http\Controllers\Books\SettingsController;
use App\Http\Controllers\Controller;
use App\Mail\Letter;
use App\Models\User;
use App\Services\Codes;
use App\Services\Companies;
use App\Services\Demo;
use App\Services\Google;
use App\Services\Logins;
use App\Services\Me;
use App\Support\Clock;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use App\Support\Password;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Signing up, logging in and out, invites and forgotten passwords. */
class AuthController extends Controller
{
    public function __construct(private readonly Logins $logins, private readonly Codes $codes, private readonly Me $me) {}

    public static function password(): Field
    {
        return Field::need('Password', 200);
    }

    public static function companyFields(): array
    {
        return ['name' => Field::need('Business name', 120), 'pan' => Field::pan(), 'vat_registered' => Field::flag()->default(true), 'address' => Field::text(300), 'phone' => Field::text(40), 'email' => Field::text(200), 'agree' => Field::flag()->default(false)] + SettingsController::setupFields();
    }

    public function me(Request $request): array
    {
        return $this->me->show($request->user());
    }

    private function login(User $user, string $action, string $to = '/organizations'): Response
    {
        $this->logins->enter($user, $action);

        return $this->done($this->isInertia() ? [] : $this->me->show($user->fresh()), $to);
    }

    private function isInertia(): bool
    {
        return (bool) request()->header('X-Inertia');
    }

    private function assertNew(string $email): void
    {
        if (User::firstWhere('email', $email)) {
            throw new Bad('An account with that email already exists. Log in instead', 409);
        }
    }

    // ---------- with a password

    public function signup(Request $request): Response
    {
        if (! config('khata.signups')) {
            throw new Bad('New sign-ups are closed. Ask for an invite', 403);
        }
        $b = Input::check($request->all(), ['name' => Field::need('Your name', 100), 'email' => Field::email(), 'password' => self::password(), 'company' => Field::group(self::companyFields())->optional(), 'sample' => Field::flag()->default(false)]);
        Password::check($b['password'], $b['name'], $b['email'], $b['company']['name'] ?? null);
        $this->assertNew($b['email']);

        // The account is only made once the emailed code comes back, so nobody can take an address that is not theirs.
        return $this->done($this->codes->start('signup', $b['email'], payload: ['name' => $b['name'], 'hash' => Hash::make($b['password']), 'company' => $b['company'], 'sample' => $b['sample']]));
    }

    public function otp(Request $request, Companies $companies, Demo $demo): Response
    {
        $b = Input::check($request->all(), ['challenge' => Field::need('The code', 100), 'code' => Field::need('The code', 6, '/^\d{6}$/D', 'Enter the 6-digit code'), 'trust' => Field::flag()->default(false)]);
        $c = $this->codes->check($b['challenge'], $b['code']);
        if ($c['kind'] === 'confirm') {
            Db::run('UPDATE users SET email_verified=1 WHERE id=? AND email=?', $c['user_id'], $c['email']);

            return $this->done($this->isInertia() ? [] : $this->me->show(User::find($c['user_id'])));
        }
        $p = $c['payload'];
        $new = $c['kind'] === 'signup';
        [$user, $action, $link] = Db::tx(function () use ($c, $p, $new, $companies, $demo) {
            $link = isset($p['invite']) ? $this->logins->openLink($p['invite'], 'invite') : null;
            $action = 'Logged in';
            if ($new) {
                $this->assertNew($c['email']);
                $user = User::create(['email' => $c['email'], 'name' => $p['name'], 'password_hash' => $p['hash'], 'email_verified' => 1, 'created_at' => Clock::ms()])->fresh();
                $action = 'Signed up';
                if (! empty($p['company'])) {
                    $ctx = $this->logins->ctx($user->id);
                    $ctx->co = $companies->create($ctx, $p['company']);
                    if (! empty($p['sample'])) {
                        $demo->fill($ctx);
                    }
                }
            } else {
                $user = User::find($c['user_id']);
                $user->update(['email_verified' => 1]);
            }
            if ($link) {
                $this->logins->joinByLink($link, $user->id);
                $action = 'Accepted an invite';
            }

            return [$user, $action, $link];
        });
        if ($new || $b['trust']) {
            $this->logins->trustDevice($user->id);
        }
        if ($new) {
            $company = $p['company']['name'] ?? ($link ? Db::one('SELECT name FROM companies WHERE id=?', $link['company_id'])['name'] : 'your business');
            defer(fn () => Letter::welcome($user->name, $company)->sendTo($user->email));
        }

        return $this->login($user, $action, $link ? '/' : ($new && empty($p['company']) ? '/new-company' : '/organizations'));
    }

    public function resend(Request $request): Response
    {
        return $this->done($this->codes->resend(Input::check($request->all(), ['challenge' => Field::need('The code', 100)])['challenge']));
    }

    public function store(Request $request): Response
    {
        $b = Input::check($request->all(), ['email' => Field::email(), 'password' => self::password(), 'code' => Field::text(40)]);
        $user = User::firstWhere('email', $b['email']);
        if (! $this->logins->verify($user, $b['password'], $b['code'])) {
            return $this->done(['need_code' => true]);
        }
        if ($this->logins->needsEmailCode($user)) {
            return $this->done($this->codes->start('login', $user->email, $user->id));
        }

        return $this->login($user, 'Logged in');
    }

    public function destroy(Request $request): Response
    {
        if ($user = $request->user()) {
            Db::audit($this->logins->ctx($user->id), 'Logged out');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        $to = $request->input('to') === 'signup' ? '/signup' : '/login';

        return $this->done(to: $to);
    }

    /** The look-only demo. */
    public function demo(Request $request, Demo $demo): Response
    {
        if (! config('khata.demo')) {
            throw new Bad('The demo is switched off here', 404);
        }
        if ($request->user() && ! $request->user()->isDemo()) {
            throw new Bad('Log out first to open the demo');
        }
        $user = $demo->visitor();
        $this->logins->enter($user, null, 500);

        return $this->done($this->isInertia() ? [] : $this->me->show($user), '/');
    }

    // ---------- forgotten passwords

    public function forgot(Request $request): Response
    {
        $b = Input::check($request->all(), ['email' => Field::email()]);
        $user = User::firstWhere('email', $b['email']);
        if ($user && Db::one("SELECT count(*) n FROM links WHERE kind='reset' AND user_id=? AND expires_at>?", $user->id, Clock::ms())['n'] < 4) {
            $link = $this->logins->makeLink('reset', ['user_id' => $user->id], 3600_000);
            Db::audit($this->logins->ctx($user->id), 'Password reset asked for');
            defer(fn () => Letter::reset($link)->sendTo($user->email));
        }

        return $this->done(['ok' => true, 'mail_on' => Site::mailOn()]); // the same answer whether or not the account exists
    }

    public function reset(Request $request): Response
    {
        $b = Input::check($request->all(), ['token' => Field::need('The link', 100), 'password' => self::password()]);
        $user = User::findOrFail($this->logins->openLink($b['token'], 'reset')['user_id']);
        Password::check($b['password'], $user->name, $user->email);
        $hash = Hash::make($b['password']);
        Db::tx(function () use ($b, $user, $hash) {
            $this->logins->openLink($b['token'], 'reset'); // checked again: still unused after the slow password step
            $user->update(['password_hash' => $hash, 'failed_count' => 0, 'locked_until' => 0]);
            Db::run("UPDATE links SET used_at=? WHERE kind='reset' AND user_id=?", Clock::ms(), $user->id);
            Db::run('DELETE FROM devices WHERE user_id=?', $user->id);
            Db::audit($this->logins->ctx($user->id), 'Password reset');
        });
        if ($request->user()?->is($user)) {
            Auth::logout();
            $request->session()->invalidate();
        }
        $this->logins->endAll($user->id);

        return $this->done(to: '/login');
    }

    // ---------- invites

    public function invite(Request $request): Response
    {
        $link = $this->logins->openLink(Input::check($request->all(), ['token' => Field::need('The link', 100)])['token'], 'invite');

        return response()->json(['email' => $link['email'], 'role' => $link['role'], 'company' => Db::one('SELECT name FROM companies WHERE id=?', $link['company_id'])['name'], 'existing' => User::where('email', $link['email'])->exists()]);
    }

    public function acceptInvite(Request $request): Response
    {
        $b = Input::check($request->all(), ['token' => Field::need('The link', 100), 'name' => Field::text(100), 'password' => self::password(), 'code' => Field::text(40)]);
        $link = $this->logins->openLink($b['token'], 'invite');
        $user = User::firstWhere('email', $link['email']);
        if (! $user) {
            if (! $b['name']) {
                throw new Bad('Your name is required');
            }
            Password::check($b['password'], $b['name'], $link['email']);

            return $this->done($this->codes->start('signup', $link['email'], payload: ['name' => $b['name'], 'hash' => Hash::make($b['password']), 'invite' => $b['token']]));
        }
        if (! $this->logins->verify($user, $b['password'], $b['code'])) {
            return $this->done(['need_code' => true]);
        }
        if ($this->logins->needsEmailCode($user)) {
            return $this->done($this->codes->start('login', $user->email, $user->id, ['invite' => $b['token']]));
        }
        Db::tx(fn () => $this->logins->joinByLink($this->logins->openLink($b['token'], 'invite'), $user->id)); // still unused after the slow password step

        return $this->login($user, 'Accepted an invite', '/');
    }

    // ---------- with Google

    public function google(Request $request, Google $google): RedirectResponse
    {
        if (! $google->on()) {
            return redirect('/login?google=off');
        }
        [$url, $saved] = $google->start();
        $request->session()->put('google', $saved + ['until' => time() + 600]);

        return redirect()->away($url);
    }

    public function googleBack(Request $request, Google $google): RedirectResponse
    {
        $saved = $request->session()->pull('google');
        $back = fn (string $why) => redirect("/login?google=$why");
        if (! $google->on()) {
            return $back('off');
        }
        if ($request->query('error')) {
            return $back('stopped');
        }
        if (! $saved || $saved['until'] < time() || ! is_string($request->query('code')) || $request->query('state') !== $saved['state']) {
            return $back('again');
        }
        try {
            $g = $google->whoIs($request->query('code'), $saved);
        } catch (Throwable $e) {
            Log::warning("Google log in failed: {$e->getMessage()}");

            return $back('failed');
        }
        $user = User::firstWhere('google_sub', $g['sub']);
        $action = 'Logged in with Google';
        if (! $user && $user = User::firstWhere('email', $g['email'])) {
            // Join the two only when Google surely owns the mailbox. An unconfirmed old account may belong to someone else, so its password stops working.
            if (! $g['sure'] || $user->isDemo() || $user->google_sub) {
                return $back('password');
            }
            if (! $user->email_verified) {
                $user->update(['password_hash' => User::NO_PASSWORD]);
                $this->logins->endAll($user->id);
            }
            $user->update(['google_sub' => $g['sub'], 'email_verified' => 1]);
            Db::audit($this->logins->ctx($user->id), 'Google log in connected');
        } elseif (! $user) {
            if (! config('khata.signups') && ! ($g['sure'] && Db::one("SELECT 1 x FROM links WHERE kind='invite' AND email=? AND used_at IS NULL AND expires_at>?", $g['email'], Clock::ms()))) {
                return $back('closed');
            }
            $user = User::create(['email' => $g['email'], 'name' => $g['name'], 'password_hash' => User::NO_PASSWORD, 'google_sub' => $g['sub'], 'email_verified' => (int) $g['sure'], 'created_at' => Clock::ms()])->fresh();
            $action = 'Signed up with Google';
            if ($g['sure']) {
                defer(fn () => Letter::welcome($g['name'], 'your business')->sendTo($g['email']));
            }
        }
        if ($user->totp_enabled) {
            $request->session()->put('google_waits', ['uid' => $user->id, 'until' => time() + 600]);

            return $back('code');
        }
        $this->logins->enter($user, $action);

        return redirect($user->wasRecentlyCreated || $action === 'Signed up with Google' ? '/new-company' : '/organizations');
    }

    /** Google said who it is; the authenticator code is still needed. */
    public function googleCode(Request $request): Response
    {
        ['code' => $code] = Input::check($request->all(), ['code' => Field::need('The code', 40)]);
        $wait = $request->session()->get('google_waits');
        $user = $wait && $wait['until'] > time() ? User::find($wait['uid']) : null;
        if (! $user?->totp_enabled) {
            throw new Bad('That took too long. Press Continue with Google again', 401);
        }
        $this->logins->assertNotPaused($user);
        $this->logins->secondStep($user, $code);
        $this->logins->clearFailures($user);
        $request->session()->forget('google_waits');

        return $this->login($user, 'Logged in with Google');
    }
}
