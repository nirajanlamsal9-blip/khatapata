<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Mail\Letter;
use App\Support\Clock;
use App\Support\Db;
use App\Support\Site;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/** One-time codes sent by email: for signing up, for a new device, and to confirm an address. */
class Codes
{
    private const LIFE = 10 * 60_000;

    private const WAIT = 45_000;

    private const TRIES = 5;

    private const SENDS = 4;

    private const PER_HOUR = 6;

    /** Six digits are easy to guess offline, so the stored hash is keyed with the app's secret. */
    private function hash(string $id, string $code): string
    {
        return hash_hmac('sha256', $id.$code, config('app.key'));
    }

    private function fresh(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /** Sends a code. Gives back what the page needs to ask for it. */
    public function start(string $kind, string $email, ?int $user_id = null, ?array $payload = null): array
    {
        $now = Clock::ms();
        Db::run('DELETE FROM challenges WHERE created_at<?', $now - 86400_000);
        if (Db::one('SELECT count(*) n FROM challenges WHERE email=? AND created_at>?', $email, $now - 3600_000)['n'] >= self::PER_HOUR) {
            throw new Bad('Too many codes were asked for. Wait an hour and try again', 429);
        }
        $token = Str::random(43);
        $id = hash('sha256', $token);
        $code = $this->fresh();
        Db::run('INSERT INTO challenges (id, kind, email, user_id, payload, code_hash, sent_at, created_at, expires_at) VALUES (?,?,?,?,?,?,?,?,?)', $id, $kind, $email, $user_id, $payload ? Crypt::encryptString(json_encode($payload)) : null, $this->hash($id, $code), $now, $now, $now + self::LIFE);

        return ['need_otp' => true, 'kind' => $kind, 'challenge' => $token, 'email' => $email, 'emailed' => Letter::code($code, $kind)->sendTo($email), 'mail_on' => Site::mailOn(), 'wait' => self::WAIT / 1000];
    }

    private function load(string $token): array
    {
        return Db::one('SELECT * FROM challenges WHERE id=? AND expires_at>?', hash('sha256', $token), Clock::ms()) ?? throw new Bad('This code has expired. Start again', 410);
    }

    public function resend(string $token): array
    {
        $c = $this->load($token);
        $now = Clock::ms();
        if ($c['sends'] >= self::SENDS) {
            throw new Bad('No more codes can be sent for this try. Start again', 429);
        }
        if ($now - $c['sent_at'] < self::WAIT) {
            throw new Bad('Wait a moment before asking for another code', 429);
        }
        $code = $this->fresh();
        Db::run('UPDATE challenges SET code_hash=?, sent_at=?, sends=sends+1, expires_at=? WHERE id=?', $this->hash($c['id'], $code), $now, $now + self::LIFE, $c['id']);

        return ['emailed' => Letter::code($code, $c['kind'])->sendTo($c['email']), 'wait' => self::WAIT / 1000];
    }

    /** Uses up the challenge and returns it. Five wrong tries, over all resends, end it. */
    public function check(string $token, string $code): array
    {
        $c = $this->load($token);
        Db::run('UPDATE challenges SET attempts=attempts+1 WHERE id=?', $c['id']); // counted before it is read, so tries at the same moment cannot slip through
        if (Db::one('SELECT attempts FROM challenges WHERE id=?', $c['id'])['attempts'] > self::TRIES) {
            throw new Bad('Too many wrong codes. Start again', 429);
        }
        if (! hash_equals($c['code_hash'], $this->hash($c['id'], $code))) {
            throw new Bad('That code is not right', 401);
        }
        Db::run('UPDATE challenges SET expires_at=0, payload=NULL WHERE id=?', $c['id']); // kept a day so the hourly limit still counts it

        return ['payload' => $c['payload'] ? json_decode(Crypt::decryptString($c['payload']), true) : []] + $c;
    }
}
