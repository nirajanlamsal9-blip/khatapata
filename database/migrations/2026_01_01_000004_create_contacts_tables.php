<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Customers, suppliers and leads.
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
            CREATE TABLE contact_groups (id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), name TEXT NOT NULL, UNIQUE (company_id, id), UNIQUE (company_id, name)) STRICT;

            CREATE TABLE contacts (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id),
              kind TEXT NOT NULL CHECK (kind IN ('customer','supplier','both','lead')), name TEXT NOT NULL,
              pan TEXT, phone TEXT, email TEXT, address TEXT, group_id INTEGER,
              credit_days INTEGER NOT NULL DEFAULT 0, credit_limit INTEGER NOT NULL DEFAULT 0, notes TEXT, active INTEGER NOT NULL DEFAULT 1,
              UNIQUE (company_id, id), FOREIGN KEY (company_id, group_id) REFERENCES contact_groups(company_id, id)
            ) STRICT;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS contacts');
        DB::statement('DROP TABLE IF EXISTS contact_groups');
    }
};
