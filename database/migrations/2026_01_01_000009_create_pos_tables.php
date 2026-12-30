<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Counter sales and bills on hold.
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
            CREATE TABLE pos_shifts ( -- one person's turn at the cash drawer
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), user_id INTEGER NOT NULL REFERENCES users(id),
              opened_at INTEGER NOT NULL, opening_cash INTEGER NOT NULL CHECK (opening_cash >= 0),
              closed_at INTEGER, expected_cash INTEGER, counted_cash INTEGER, notes TEXT, UNIQUE (company_id, id)
            ) STRICT;

            CREATE UNIQUE INDEX pos_one_open ON pos_shifts(company_id, user_id) WHERE closed_at IS NULL;

            CREATE TABLE "pos_sales" (
              document_id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL, method TEXT NOT NULL, -- 'mixed' when split
              tendered INTEGER NOT NULL DEFAULT 0, change_due INTEGER NOT NULL DEFAULT 0, key TEXT NOT NULL, UNIQUE (company_id, key),
              FOREIGN KEY (company_id, document_id) REFERENCES documents(company_id, id)
            ) STRICT;

            CREATE TABLE pos_holds (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), label TEXT NOT NULL, cart TEXT NOT NULL, created_by INTEGER NOT NULL, created_at INTEGER NOT NULL
            ) STRICT;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS pos_holds');
        DB::statement('DROP TABLE IF EXISTS pos_sales');
        DB::statement('DROP TABLE IF EXISTS pos_shifts');
    }
};
