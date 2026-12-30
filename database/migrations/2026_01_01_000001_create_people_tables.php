<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Accounts of people: log in codes, remembered browsers and one-time links.
 *
 * Money is integer paisa, quantity is integer thousandths, dates are AD text (YYYY-MM-DD), times are milliseconds.
 * Written as SQL because the schema leans on things the schema builder cannot say: STRICT tables,
 * composite foreign keys that keep companies apart, partial indexes and triggers.
 */
return new class extends Migration
{
    public function up(): void
    {
        \App\Support\Db::script(<<<'SQL'
            CREATE TABLE users (
              id INTEGER PRIMARY KEY, email TEXT NOT NULL COLLATE NOCASE UNIQUE, name TEXT NOT NULL,
              password_hash TEXT NOT NULL, totp_secret TEXT, totp_enabled INTEGER NOT NULL DEFAULT 0,
              totp_last_step INTEGER NOT NULL DEFAULT 0, recovery_codes TEXT NOT NULL DEFAULT '[]',
              failed_count INTEGER NOT NULL DEFAULT 0, locked_until INTEGER NOT NULL DEFAULT 0,
              is_platform_admin INTEGER NOT NULL DEFAULT 0, created_at INTEGER NOT NULL, last_login_at INTEGER
            , email_verified INTEGER NOT NULL DEFAULT 0, google_sub TEXT) STRICT;

            CREATE UNIQUE INDEX users_google ON users(google_sub);

            CREATE TABLE challenges ( -- a one-time code waiting to be typed; only a keyed hash of it is kept
                  id TEXT PRIMARY KEY, kind TEXT NOT NULL CHECK (kind IN ('signup','login','confirm')), email TEXT NOT NULL COLLATE NOCASE, user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
                  payload TEXT, code_hash TEXT NOT NULL, attempts INTEGER NOT NULL DEFAULT 0, sends INTEGER NOT NULL DEFAULT 1, sent_at INTEGER NOT NULL, created_at INTEGER NOT NULL, expires_at INTEGER NOT NULL
                ) STRICT;

            CREATE INDEX challenges_email ON challenges(email, created_at);

            CREATE TABLE devices (token_hash TEXT PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, expires_at INTEGER NOT NULL) STRICT;

            CREATE TABLE links ( -- one-time invite and password-reset links; only a hash is kept
              token_hash TEXT PRIMARY KEY, kind TEXT NOT NULL CHECK (kind IN ('invite','reset')),
              company_id INTEGER REFERENCES companies(id), email TEXT, role TEXT, user_id INTEGER REFERENCES users(id),
              expires_at INTEGER NOT NULL, used_at INTEGER, created_by INTEGER
            ) STRICT;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS links');
        DB::statement('DROP TABLE IF EXISTS devices');
        DB::statement('DROP TABLE IF EXISTS challenges');
        DB::statement('DROP TABLE IF EXISTS users');
    }
};
