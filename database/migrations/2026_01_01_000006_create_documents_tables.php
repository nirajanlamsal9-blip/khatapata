<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Quotations, orders, invoices, bills, expenses and notes, with scanned files.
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
            CREATE TABLE documents (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id),
              type TEXT NOT NULL CHECK (type IN ('quotation','sales_order','invoice','credit_note','purchase_order','bill','expense','debit_note')),
              number TEXT, status TEXT NOT NULL CHECK (status IN ('draft','approved','converted','void')),
              contact_id INTEGER, date TEXT NOT NULL, due_date TEXT, reference TEXT, warehouse_id INTEGER,
              inclusive INTEGER NOT NULL DEFAULT 0, subtotal INTEGER NOT NULL, discount INTEGER NOT NULL DEFAULT 0,
              net INTEGER NOT NULL, taxable INTEGER NOT NULL, exempt INTEGER NOT NULL, zero INTEGER NOT NULL, vat INTEGER NOT NULL,
              total INTEGER NOT NULL, tds_bp INTEGER NOT NULL DEFAULT 0, tds INTEGER NOT NULL DEFAULT 0, payable INTEGER NOT NULL,
              is_import INTEGER NOT NULL DEFAULT 0, customs_no TEXT, restock INTEGER NOT NULL DEFAULT 1,
              ref_doc_id INTEGER, from_doc_id INTEGER, notes TEXT, reason TEXT, void_reason TEXT, print_count INTEGER NOT NULL DEFAULT 0, printed_at INTEGER, printed_by INTEGER,
              created_by INTEGER NOT NULL, created_at INTEGER NOT NULL, approved_by INTEGER, approved_at INTEGER,
              UNIQUE (company_id, id), UNIQUE (company_id, type, number),
              FOREIGN KEY (company_id, contact_id) REFERENCES contacts(company_id, id),
              FOREIGN KEY (company_id, warehouse_id) REFERENCES warehouses(company_id, id),
              FOREIGN KEY (company_id, ref_doc_id) REFERENCES documents(company_id, id),
              FOREIGN KEY (company_id, from_doc_id) REFERENCES documents(company_id, id)
            ) STRICT;

            CREATE INDEX documents_list ON documents(company_id, type, date);

            CREATE INDEX documents_ref ON documents(ref_doc_id);

            CREATE TRIGGER document_no_delete BEFORE DELETE ON documents WHEN OLD.status <> 'draft' BEGIN SELECT RAISE(ABORT, 'Only drafts can be deleted'); END;

            CREATE TRIGGER document_frozen BEFORE UPDATE OF number, contact_id, date, net, vat, total, payable, taxable, type, company_id ON documents
            WHEN OLD.status <> 'draft' BEGIN SELECT RAISE(ABORT, 'Approved papers cannot be changed'); END;

            CREATE TABLE doc_lines (
              id INTEGER PRIMARY KEY, document_id INTEGER NOT NULL, company_id INTEGER NOT NULL, product_id INTEGER, account_id INTEGER,
              description TEXT NOT NULL, unit TEXT, qty INTEGER NOT NULL, rate INTEGER NOT NULL, disc_bp INTEGER NOT NULL DEFAULT 0,
              entered INTEGER NOT NULL, tax TEXT NOT NULL, net INTEGER NOT NULL, vat INTEGER NOT NULL, cost INTEGER NOT NULL DEFAULT 0, ref_line_id INTEGER,
              FOREIGN KEY (company_id, document_id) REFERENCES documents(company_id, id),
              FOREIGN KEY (company_id, product_id) REFERENCES products(company_id, id),
              FOREIGN KEY (company_id, account_id) REFERENCES accounts(company_id, id)
            ) STRICT;

            CREATE INDEX doc_lines_doc ON doc_lines(document_id);

            CREATE INDEX doc_lines_ref ON doc_lines(ref_line_id);

            CREATE TABLE files (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), name TEXT NOT NULL, mime TEXT NOT NULL, size INTEGER NOT NULL,
              stored_as TEXT NOT NULL, document_id INTEGER, uploaded_by INTEGER NOT NULL, created_at INTEGER NOT NULL,
              FOREIGN KEY (company_id, document_id) REFERENCES documents(company_id, id)
            ) STRICT;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS files');
        DB::statement('DROP TABLE IF EXISTS doc_lines');
        DB::statement('DROP TABLE IF EXISTS documents');
    }
};
