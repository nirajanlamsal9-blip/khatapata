<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Money in and out, and the bills it was matched to.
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
            CREATE TABLE payments (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id),
              type TEXT NOT NULL CHECK (type IN ('receipt','payment')), number TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'approved' CHECK (status IN ('approved','void')),
              contact_id INTEGER NOT NULL, account_id INTEGER NOT NULL, date TEXT NOT NULL,
              amount INTEGER NOT NULL CHECK (amount > 0), tds INTEGER NOT NULL DEFAULT 0 CHECK (tds >= 0),
              method TEXT NOT NULL, cheque_no TEXT, cheque_date TEXT, cheque_status TEXT CHECK (cheque_status IN ('pending','cleared','bounced')),
              notes TEXT, void_reason TEXT, created_by INTEGER NOT NULL, created_at INTEGER NOT NULL, cheque_bank TEXT,
              UNIQUE (company_id, id), UNIQUE (company_id, type, number),
              FOREIGN KEY (company_id, contact_id) REFERENCES contacts(company_id, id),
              FOREIGN KEY (company_id, account_id) REFERENCES accounts(company_id, id)
            ) STRICT;

            CREATE TABLE allocations (
              payment_id INTEGER NOT NULL, document_id INTEGER NOT NULL, company_id INTEGER NOT NULL, amount INTEGER NOT NULL CHECK (amount > 0),
              PRIMARY KEY (payment_id, document_id),
              FOREIGN KEY (company_id, payment_id) REFERENCES payments(company_id, id),
              FOREIGN KEY (company_id, document_id) REFERENCES documents(company_id, id)
            ) STRICT;

            CREATE INDEX allocations_doc ON allocations(document_id);

            CREATE VIEW doc_due AS SELECT d.id,
              d.payable - coalesce((SELECT sum(amount) FROM allocations a WHERE a.document_id = d.id), 0)
                        - coalesce((SELECT sum(payable) FROM documents n WHERE n.ref_doc_id = d.id AND n.status = 'approved'), 0) AS due
              FROM documents d;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS doc_due');
        DB::statement('DROP TABLE IF EXISTS allocations');
        DB::statement('DROP TABLE IF EXISTS payments');
    }
};
