<?php

namespace App\Http\Controllers\Account;

use App\Exceptions\Bad;
use App\Http\Controllers\Controller;
use App\Services\Logins;
use App\Services\Me;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use App\Support\Password;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** The signed-in person's own account: name, password, two-step login and where they are logged in. */
class ProfileController extends Controller
{
    public function __construct(private readonly Logins $logins, private readonly Me $me) {}

    public function screen(Request $request): Page
    {
        return Inertia::render('settings/Profile', ['sessions' => fn () => $this->sessions($request)]);
    }

    private function mine(Request $request): Response
    {
        return $this->done($request->header('X-Inertia') ? [] : $this->me->show($request->user()->fresh()));
    }

    /** Asks for the password again before something important. */
    private function confirm(Request $request, array $more = []): array
    {
        $b = Input::check($request->all(), ['password' => AuthController::password()] + $more);
        $this->logins->verify($request->user(), $b['password'], twoStep: false);

        return $b;
    }

    public function update(Request $request): Response
    {
        $request->user()->update(Input::check($request->all(), ['name' => Field::need('Your name', 100)]));

        return $this->mine($request);
    }

    public function password(Request $request): Response
    {
        $user = $request->user();
        $b = $this->confirm($request, ['new_password' => AuthController::password()]);
        Password::check($b['new_password'], $user->name, $user->email);
        $user->update(['password_hash' => Hash::make($b['new_password'])]);
        Db::run('DELETE FROM devices WHERE user_id=?', $user->id);
        $this->logins->endAll($user->id);
        $this->logins->enter($user, 'Password changed');

        return $this->mine($request);
    }

    public function sessions(Request $request): array
    {
        if ($request->user()->isDemo()) {
            return []; // other visitors stay private
        }

        return array_map(fn ($s) => ['id' => substr(hash('sha256', $s['id']), 0, 16), 'last_seen' => $s['last_activity'] * 1000, 'ip' => $s['ip_address'], 'user_agent' => $s['user_agent'], 'current' => (int) ($s['id'] === $request->session()->getId())],
            Db::all('SELECT id, ip_address, user_agent, last_activity FROM sessions WHERE user_id=? AND last_activity>? ORDER BY last_activity DESC', $request->user()->id, time() - config('session.lifetime') * 60));
    }

    public function endSessions(Request $request): Response
    {
        $this->logins->endAll($request->user()->id, keepThis: true);
        Db::audit($this->logins->ctx($request->user()->id), 'Logged out other devices');

        return $this->done();
    }

    // ---------- two-step login

    public function startTwoStep(Request $request): Response
    {
        $this->confirm($request);
        $user = $request->user();
        if ($user->totp_enabled) {
            throw new Bad('Two-step login is already on');
        }
        $secret = Totp::secret();
        $user->update(['totp_secret' => Crypt::encryptString($secret)]);

        return $this->done(['secret' => $secret, 'uri' => 'otpauth://totp/Khatapataapp:'.rawurlencode($user->email)."?secret=$secret&issuer=Khatapataapp"]);
    }

    public function enableTwoStep(Request $request): Response
    {
        ['code' => $code] = Input::check($request->all(), ['code' => Field::need('The code', 6, '/^\d{6}$/D', 'Enter the 6-digit code')]);
        $user = $request->user();
        if (! $user->totp_secret || $user->totp_enabled) {
            throw new Bad('Start again');
        }
        $step = Totp::check(Crypt::decryptString($user->totp_secret), $code);
        if (! $step) {
            throw new Bad('That code is not right. Check the time on your phone');
        }
        $codes = Totp::recoveryCodes();
        $user->update(['totp_enabled' => 1, 'totp_last_step' => $step, 'recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $codes)]);
        Db::audit($this->logins->ctx($user->id), 'Two-step login turned on');

        return $this->done(['codes' => $codes]);
    }

    public function disableTwoStep(Request $request): Response
    {
        $b = Input::check($request->all(), ['password' => AuthController::password(), 'code' => Field::need('The code', 40, '/^.{6,}$/D', 'Enter the 6-digit code')]);
        $user = $request->user();
        $this->logins->verify($user, $b['password'], $b['code']);
        $user->update(['totp_enabled' => 0, 'totp_secret' => null, 'recovery_codes' => []]);
        Db::audit($this->logins->ctx($user->id), 'Two-step login turned off');

        return $this->done();
    }
}
