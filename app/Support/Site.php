<?php

namespace App\Support;

/** Settings the super admin keeps in the site_settings table: the AI helper and Google log in. */
final class Site
{
    public static function read(string $key): array
    {
        return json_decode(Db::one('SELECT value FROM site_settings WHERE key=?', $key)['value'] ?? '{}', true) ?? [];
    }

    public static function write(string $key, array $value): void
    {
        Db::run('INSERT INTO site_settings (key, value) VALUES (?, ?) ON CONFLICT (key) DO UPDATE SET value=excluded.value', $key, json_encode((object) $value, JSON_UNESCAPED_UNICODE));
    }

    public static function forget(string $key): void
    {
        Db::run('DELETE FROM site_settings WHERE key=?', $key);
    }

    public static function origin(): string
    {
        return rtrim(config('app.url'), '/');
    }

    /** Emails really leave this computer; otherwise they are written to storage/logs/mail.log. */
    public static function mailOn(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null], true) || config('khata.mail_test');
    }
}
