<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * What the super admin looks after, and the activity log.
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
            CREATE TABLE subscription_payments ( -- what a business paid the person who runs the site; not part of its books
                  id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), plan TEXT NOT NULL, from_date TEXT NOT NULL, to_date TEXT NOT NULL, amount INTEGER NOT NULL CHECK (amount >= 0),
                  method TEXT NOT NULL, note TEXT, before_plan TEXT NOT NULL, before_until TEXT, cancelled INTEGER NOT NULL DEFAULT 0, created_by INTEGER NOT NULL, created_at INTEGER NOT NULL
                ) STRICT;

            CREATE INDEX subscription_payments_company ON subscription_payments(company_id, id);

            CREATE TABLE posts (id INTEGER PRIMARY KEY, slug TEXT NOT NULL UNIQUE, title TEXT NOT NULL, summary TEXT NOT NULL, body TEXT NOT NULL, look INTEGER NOT NULL DEFAULT 0, live INTEGER NOT NULL DEFAULT 0, created_at INTEGER NOT NULL, updated_at INTEGER NOT NULL) STRICT;

            CREATE TABLE site_settings (key TEXT PRIMARY KEY, value TEXT NOT NULL) STRICT;

            CREATE TABLE ai_use (day TEXT PRIMARY KEY, n INTEGER NOT NULL) STRICT;

            CREATE TABLE audit_log (
              id INTEGER PRIMARY KEY, company_id INTEGER, user_id INTEGER, action TEXT NOT NULL, detail TEXT, ip TEXT, at INTEGER NOT NULL
            ) STRICT;

            CREATE INDEX audit_company ON audit_log(company_id, at);

            CREATE TRIGGER audit_frozen BEFORE UPDATE ON audit_log BEGIN SELECT RAISE(ABORT, 'The activity log cannot be changed'); END;

            CREATE TRIGGER audit_no_delete BEFORE DELETE ON audit_log BEGIN SELECT RAISE(ABORT, 'The activity log cannot be deleted'); END;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS audit_log');
        DB::statement('DROP TABLE IF EXISTS ai_use');
        DB::statement('DROP TABLE IF EXISTS site_settings');
        DB::statement('DROP TABLE IF EXISTS posts');
        DB::statement('DROP TABLE IF EXISTS subscription_payments');
    }
};
