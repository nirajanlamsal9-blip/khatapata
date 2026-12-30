<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Additional cost of a purchase bill: freight, customs duty, insurance. It becomes part of the cost of the goods.
 * account_id is where the money came from or is owed; empty means the supplier of the bill charges it.
 */
return new class extends Migration
{
    public function up(): void
    {
        \App\Support\Db::script(<<<'SQL'
            CREATE TABLE doc_costs (
              id INTEGER PRIMARY KEY, document_id INTEGER NOT NULL, company_id INTEGER NOT NULL, name TEXT NOT NULL, account_id INTEGER, amount INTEGER NOT NULL CHECK (amount > 0),
              FOREIGN KEY (company_id, document_id) REFERENCES documents(company_id, id),
              FOREIGN KEY (company_id, account_id) REFERENCES accounts(company_id, id)
            ) STRICT;

            CREATE INDEX doc_costs_doc ON doc_costs(document_id);

            CREATE TRIGGER doc_cost_no_update BEFORE UPDATE ON doc_costs WHEN (SELECT status FROM documents WHERE id=OLD.document_id) <> 'draft' BEGIN SELECT RAISE(ABORT, 'Approved papers cannot be changed'); END;

            CREATE TRIGGER doc_cost_no_delete BEFORE DELETE ON doc_costs WHEN (SELECT status FROM documents WHERE id=OLD.document_id) <> 'draft' BEGIN SELECT RAISE(ABORT, 'Approved papers cannot be changed'); END;

            ALTER TABLE documents ADD COLUMN cost_split TEXT NOT NULL DEFAULT 'value' CHECK (cost_split IN ('value','qty'));

            ALTER TABLE doc_lines ADD COLUMN extra INTEGER NOT NULL DEFAULT 0;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS doc_costs');
        DB::statement('ALTER TABLE doc_lines DROP COLUMN extra');
        DB::statement('ALTER TABLE documents DROP COLUMN cost_split');
    }
};
