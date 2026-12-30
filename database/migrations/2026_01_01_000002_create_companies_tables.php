<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Organizations, who is in them, and requests to join.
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
            CREATE TABLE companies (
              id INTEGER PRIMARY KEY, name TEXT NOT NULL, pan TEXT, vat_registered INTEGER NOT NULL DEFAULT 1,
              address TEXT, phone TEXT, email TEXT, invoice_footer TEXT, lock_date TEXT,
              plan TEXT NOT NULL DEFAULT 'free', trial_ends TEXT, suspended INTEGER NOT NULL DEFAULT 0, created_at INTEGER NOT NULL
            , join_code TEXT, industry TEXT, start_date TEXT, slug TEXT, logo TEXT, terms_at INTEGER, pos_sales INTEGER NOT NULL DEFAULT 0, pos_inclusive INTEGER NOT NULL DEFAULT 0, print TEXT, features TEXT, report_rights TEXT, paid_until TEXT, wanted_plan TEXT) STRICT;

            CREATE UNIQUE INDEX companies_code ON companies(join_code);

            CREATE UNIQUE INDEX companies_slug ON companies(slug);

            CREATE TABLE memberships (
              company_id INTEGER NOT NULL REFERENCES companies(id), user_id INTEGER NOT NULL REFERENCES users(id),
              role TEXT NOT NULL CHECK (role IN ('owner','admin','accountant','sales','viewer')), PRIMARY KEY (company_id, user_id)
            ) STRICT;

            CREATE TABLE join_requests (
                  id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), user_id INTEGER NOT NULL REFERENCES users(id),
                  status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','declined')), created_at INTEGER NOT NULL, UNIQUE (company_id, user_id)
                ) STRICT;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS join_requests');
        DB::statement('DROP TABLE IF EXISTS memberships');
        DB::statement('DROP TABLE IF EXISTS companies');
    }
};
