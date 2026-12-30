<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Models\User;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\Site;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/** Proving who someone is, and the logins that follow from it. */
class Logins
{
    public const WRONG = 'Email or password is incorrect';

    private const PAUSED = 'This account is paused for 15 minutes after too many wrong tries';

    private const DEVICE = 'khata_device';

    private const TRUST_DAYS = 30;

    public function __construct(private readonly Request $request) {}

    public function ctx(?int $uid, ?int $co = null): Ctx
    {
        return new Ctx($co, $uid, $this->request->ip());
    }

    private function refuse(?User $user, string $why): never
    {
        if ($user) {
            Db::run('UPDATE users SET failed_count=failed_count+1 WHERE id=?', $user->id);
            $n = Db::one('SELECT failed_count FROM users WHERE id=?', $user->id)['failed_count'];
            if ($n >= 8) {
                Db::run('UPDATE users SET failed_count=0, locked_until=? WHERE id=?', Clock::ms() + 15 * 60_000, $user->id);
            }
            Db::audit($this->ctx($user->id), 'Login failed');
        }
        throw new Bad($why, 401);
    }

    private function passwordFits(?User $user, string $password): bool
    {
        // Always does the same work, so timing does not reveal whether an email exists.
        $known = $user?->hasPassword();
        $fits = password_verify($password, $known ? $user->password_hash : '$2y$'.config('hashing.bcrypt.rounds', 12).'$'.str_repeat('.', 53));

        return $known && $fits;
    }

    /**
     * Checks the password and then the second step, counting failures. Used by every place that asks for a password.
     * False means the password is right and the code from the authenticator app is still needed.
     */
    public function verify(?User $user, string $password, ?string $code = null, bool $twoStep = true): bool
    {
        $this->assertNotPaused($user);
        if (! $this->passwordFits($user, $password)) {
            $this->refuse($user, self::WRONG);
        }
        if ($user->totp_enabled && $twoStep) {
            if (! $code) {
                return false;
            }
            $this->secondStep($user, $code);
        }
        $this->clearFailures($user);

        return true;
    }

    public function assertNotPaused(?User $user): void
    {
        if ($user && $user->locked_until > Clock::ms()) {
            throw new Bad(self::PAUSED, 429);
        }
    }

    public function clearFailures(User $user): void
    {
        Db::run('UPDATE users SET failed_count=0, locked_until=0 WHERE id=?', $user->id);
    }

    /** The authenticator or a recovery code, for people who turned on two-step login. */
    public function secondStep(User $user, string $code): void
    {
        $now = $user->fresh(); // read again, so two requests racing with the same code cannot both pass
        if (preg_match('/^\d{6}$/D', $code)) {
            $step = Totp::check(Crypt::decryptString($now->totp_secret), $code, $now->totp_last_step);
            if (! $step) {
                $this->refuse($user, 'That code is not right. Codes change every 30 seconds');
            }
            $now->update(['totp_last_step' => $step]);

            return;
        }
        $hash = hash('sha256', strtolower($code));
        if (! in_array($hash, $now->recovery_codes, true)) {
            $this->refuse($user, 'That recovery code is not right');
        }
        $now->update(['recovery_codes' => array_values(array_diff($now->recovery_codes, [$hash]))]);
    }

    /** The password was right. Ask for an emailed code unless an authenticator app or a known browser already proves who it is. */
    public function needsEmailCode(User $user): bool
    {
        if (! Site::mailOn() || $user->totp_enabled) {
            return false;
        }
        $device = $this->request->cookie(self::DEVICE);

        return ! (is_string($device) && Db::one('SELECT 1 x FROM devices WHERE token_hash=? AND user_id=? AND expires_at>?', hash('sha256', $device), $user->id, Clock::ms()));
    }

    /** Browsers that already passed a code are remembered for 30 days. */
    public function trustDevice(int $uid): void
    {
        $token = Str::random(43);
        Db::run('DELETE FROM devices WHERE expires_at<?', Clock::ms());
        Db::run('INSERT INTO devices VALUES (?,?,?)', hash('sha256', $token), $uid, Clock::ms() + self::TRUST_DAYS * 86400_000);
        Cookie::queue(cookie(self::DEVICE, $token, self::TRUST_DAYS * 1440, sameSite: 'strict'));
    }

    /** Opens a login for this browser. The ten most recent stay (the shared demo login keeps more). */
    public function enter(User $user, ?string $action, int $keep = 10): void
    {
        Auth::login($user);
        $this->request->session()->put('started_at', time());
        Db::run('DELETE FROM sessions WHERE id IN (SELECT id FROM sessions WHERE user_id=? ORDER BY last_activity DESC LIMIT -1 OFFSET ?)', $user->id, $keep - 1);
        if ($action) {
            Db::run('UPDATE users SET last_login_at=? WHERE id=?', Clock::ms(), $user->id);
            Db::audit($this->ctx($user->id), $action);
        }
    }

    /** Ends every login of a person, except this browser's when $keepThis is on. */
    public function endAll(int $uid, bool $keepThis = false): void
    {
        Db::run('DELETE FROM sessions WHERE user_id=? AND id<>?', $uid, $keepThis ? $this->request->session()->getId() : '');
    }

    // ---------- one-time links: team invites and password resets. Only a hash is kept.

    public function makeLink(string $kind, array $about, int $lifeMs): string
    {
        $token = Str::random(43);
        Db::run('INSERT INTO links (token_hash, kind, company_id, email, role, user_id, expires_at, created_by) VALUES (?,?,?,?,?,?,?,?)', hash('sha256', $token), $kind, $about['company_id'] ?? null, $about['email'] ?? null, $about['role'] ?? null, $about['user_id'] ?? null, Clock::ms() + $lifeMs, $about['created_by'] ?? null);

        return Site::origin()."/$kind#$token";
    }

    public function openLink(string $token, string $kind): array
    {
        return Db::one('SELECT * FROM links WHERE token_hash=? AND kind=? AND used_at IS NULL AND expires_at>?', hash('sha256', $token), $kind, Clock::ms()) ?? throw new Bad('This link has expired or was already used. Ask for a new one', 410);
    }

    public function joinByLink(array $link, int $uid): void
    {
        Db::run('INSERT INTO memberships VALUES (?,?,?) ON CONFLICT DO NOTHING', $link['company_id'], $uid, $link['role']);
        Db::run('UPDATE links SET used_at=? WHERE token_hash=?', Clock::ms(), $link['token_hash']);
        Db::audit($this->ctx($uid, $link['company_id']), 'Joined the team', $link['role']);
        $this->request->session()->put('company', $link['company_id']);
    }
}
