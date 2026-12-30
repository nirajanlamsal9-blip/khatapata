<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;

/**
 * Moves the books of the earlier Node.js version here. The tables are the same, so the database file is taken as it
 * is: every bill, entry, stock move and seal stays exactly what it was. Passwords were scrambled in a way PHP cannot
 * check, so everyone sets a new one with "Forgot your password?".
 */
class ImportOldData extends Command
{
    protected $signature = 'khata:import-old {folder : The "data" folder of the old app} {--force : Do not ask}';

    protected $description = 'Bring in the books of the earlier (Node.js) version';

    public function handle(): int
    {
        $from = rtrim($this->argument('folder'), '/\\');
        $to = config('database.connections.sqlite.database');
        if (! is_file("$from/khatapata.db")) {
            $this->error("There is no khatapata.db in $from");

            return self::FAILURE;
        }
        $old = new PDO("sqlite:$from/khatapata.db", options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        if ((int) $old->query('PRAGMA user_version')->fetchColumn() !== 11) {
            $this->error('That database is from an older version. Start the old app once in its newest version, so that it upgrades itself, then try again.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm("This replaces everything in $to. Go on?")) {
            return self::FAILURE;
        }

        DB::purge();
        foreach ([$to, "$to-wal", "$to-shm"] as $file) {
            if (is_file($file)) {
                rename($file, "$file.before-import-".date('YmdHis'));
            }
        }
        $old->exec('VACUUM INTO '.$old->quote($to));
        unset($old);

        // the old login sessions make room for Laravel's own table; the other first tables are already right, and later changes run as usual
        DB::statement('DROP TABLE sessions');
        $this->callSilently('migrate:install');
        foreach (File::glob(database_path('migrations/2026_01_01_*.php')) as $file) {
            if (! str_contains($file, 'create_sessions_table')) {
                DB::table('migrations')->insert(['migration' => basename($file, '.php'), 'batch' => 1]);
            }
        }
        $this->callSilently('migrate', ['--force' => true]);

        File::copyDirectory("$from/files", storage_path('app/private/files'));
        $this->newKeys($from);
        DB::table('challenges')->delete();
        DB::table('devices')->delete();

        $this->info('Done. '.DB::table('companies')->count().' companies and '.DB::table('users')->count().' people are here.');
        $this->line('Everyone sets a new password with "Forgot your password?" on the log in page, or you make a link for them: php artisan khata:reset-password their@email');

        return self::SUCCESS;
    }

    /** Two-step secrets and the saved API keys were locked with the old app's secret; lock them with this app's key. */
    private function newKeys(string $from): void
    {
        $secret = is_file("$from/.secret") ? trim(file_get_contents("$from/.secret")) : null;
        $open = function (?string $sealed) use ($secret): ?string {
            $b = base64_decode((string) $sealed, true);
            $text = $secret && $b !== false && strlen($b) > 28 ? openssl_decrypt(substr($b, 28), 'aes-256-gcm', hash('sha256', $secret, true), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16)) : false;

            return $text === false ? null : $text;
        };
        foreach (User::all() as $user) {
            $totp = $open($user->totp_secret);
            $user->update(['password_hash' => User::NO_PASSWORD, 'totp_secret' => $totp ? Crypt::encryptString($totp) : null, 'totp_enabled' => $totp && $user->totp_enabled ? 1 : 0]);
        }
        foreach (['assistant' => 'key', 'google' => 'secret'] as $row => $field) {
            $value = json_decode(DB::table('site_settings')->where('key', $row)->value('value') ?? '{}', true);
            if (isset($value[$field])) {
                $plain = $open($value[$field]);
                $value[$field] = $plain ? Crypt::encryptString($plain) : null;
                DB::table('site_settings')->where('key', $row)->update(['value' => json_encode(array_filter($value, fn ($v) => $v !== null))]);
            }
        }
    }
}
