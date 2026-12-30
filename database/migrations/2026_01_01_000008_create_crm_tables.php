<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Deals and tasks.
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
            CREATE TABLE deals (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), title TEXT NOT NULL, contact_id INTEGER,
              stage TEXT NOT NULL DEFAULT 'new', amount INTEGER NOT NULL DEFAULT 0, closing_date TEXT, assignee_id INTEGER, notes TEXT, created_at INTEGER NOT NULL,
              FOREIGN KEY (company_id, contact_id) REFERENCES contacts(company_id, id), FOREIGN KEY (company_id, assignee_id) REFERENCES memberships(company_id, user_id)
            ) STRICT;

            CREATE TABLE tasks (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), title TEXT NOT NULL, due_date TEXT,
              status TEXT NOT NULL DEFAULT 'open', assignee_id INTEGER, notes TEXT, created_at INTEGER NOT NULL,
              FOREIGN KEY (company_id, assignee_id) REFERENCES memberships(company_id, user_id)
            ) STRICT;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS tasks');
        DB::statement('DROP TABLE IF EXISTS deals');
    }
};
