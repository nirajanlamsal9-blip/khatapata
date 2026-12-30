<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Support\Clock;
use App\Support\Site;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/** "Continue with Google": the OpenID Connect code flow. The browser only carries codes; the secret and the tokens stay on the server. */
class Google
{
    private const AUTH = 'https://accounts.google.com/o/oauth2/v2/auth';

    public function redirectUri(): string
    {
        return Site::origin().'/api/auth/google/callback';
    }

    public function on(): bool
    {
        $s = Site::read('google');

        return ! empty($s['id']) && ! empty($s['secret']) && ($s['on'] ?? true);
    }

    public function settings(): array
    {
        $s = Site::read('google');

        return ['id' => $s['id'] ?? '', 'has_secret' => ! empty($s['secret']), 'on' => $s['on'] ?? true, 'redirect' => $this->redirectUri(), 'origin' => Site::origin()];
    }

    public function save(string $id, ?string $secret, bool $on): void
    {
        $saved = Site::read('google')['secret'] ?? null;
        if (! $saved && ! $secret) {
            throw new Bad('Paste the client secret too');
        }
        Site::write('google', ['id' => $id, 'secret' => $secret ? Crypt::encryptString($secret) : $saved, 'on' => $on]);
    }

    /** @return array{0: string, 1: array} where to send the browser, and what to remember until it comes back */
    public function start(): array
    {
        $saved = ['state' => Str::random(43), 'nonce' => Str::random(43), 'verifier' => Str::random(86)];

        return [self::AUTH.'?'.http_build_query([
            'client_id' => Site::read('google')['id'], 'response_type' => 'code', 'scope' => 'openid email profile', 'redirect_uri' => $this->redirectUri(), 'state' => $saved['state'], 'nonce' => $saved['nonce'],
            'code_challenge' => $this->base64url(hash('sha256', $saved['verifier'], true)), 'code_challenge_method' => 'S256', 'prompt' => 'select_account',
        ]), $saved];
    }

    private function base64url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    /**
     * Trades the code for who the person is. The token comes straight from Google over HTTPS, so its claims are checked, not its signature.
     *
     * @return array{sub: string, email: string, name: string, sure: bool}
     */
    public function whoIs(string $code, array $saved): array
    {
        $s = Site::read('google');
        $r = Http::asForm()->timeout(15)->post(config('khata.google_token_url'), ['code' => $code, 'client_id' => $s['id'], 'client_secret' => Crypt::decryptString($s['secret']), 'redirect_uri' => $this->redirectUri(), 'grant_type' => 'authorization_code', 'code_verifier' => $saved['verifier']]);
        $token = $r->json('id_token');
        if ($r->failed() || ! is_string($token) || substr_count($token, '.') !== 2) {
            throw new RuntimeException("Google refused the code: {$r->json('error', $r->status())} {$r->json('error_description')}");
        }
        $c = json_decode(base64_decode(strtr(explode('.', $token)[1], '-_', '+/')), true) ?? [];
        if (! in_array($c['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true) || ($c['aud'] ?? '') !== $s['id'] || ($c['exp'] ?? 0) * 1000 <= Clock::ms() || ($c['nonce'] ?? '') !== $saved['nonce'] || empty($c['sub']) || empty($c['email'])) {
            throw new RuntimeException('The answer from Google did not match the question');
        }
        $email = strtolower(trim((string) $c['email']));

        // Google runs the mailbox itself for Gmail and for company domains it hosts. For other addresses it only checked once, maybe years ago.
        return ['sub' => (string) $c['sub'], 'email' => $email, 'name' => mb_substr(Str::squish((string) ($c['name'] ?? '') ?: explode('@', $email)[0]), 0, 100), 'sure' => ($c['email_verified'] ?? false) === true && (str_ends_with($email, '@gmail.com') || ! empty($c['hd']))];
    }
}
