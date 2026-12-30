<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Employees, attendance and payroll.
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
            CREATE TABLE employees (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), name TEXT NOT NULL, post TEXT, pan TEXT, phone TEXT, join_date TEXT, left_date TEXT,
              basic INTEGER NOT NULL, allowance INTEGER NOT NULL DEFAULT 0, ssf INTEGER NOT NULL DEFAULT 0, ssf_no TEXT, bank_name TEXT, bank_account TEXT,
              leave_days INTEGER NOT NULL DEFAULT 0, active INTEGER NOT NULL DEFAULT 1, UNIQUE (company_id, id)
            ) STRICT;

            CREATE TABLE attendance ( -- only days that are not a normal present day are written
              company_id INTEGER NOT NULL, employee_id INTEGER NOT NULL, date TEXT NOT NULL, status TEXT NOT NULL CHECK (status IN ('absent','half','leave')),
              PRIMARY KEY (employee_id, date), FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id) ON DELETE CASCADE
            ) STRICT;

            CREATE TABLE payruns (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id), period TEXT NOT NULL, -- BS month, like 2083-09
              date TEXT NOT NULL, number TEXT, status TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','approved','void')), void_reason TEXT,
              journal_id INTEGER, pay_journal_id INTEGER, created_by INTEGER NOT NULL, created_at INTEGER NOT NULL, UNIQUE (company_id, id)
            ) STRICT;

            CREATE UNIQUE INDEX payruns_period ON payruns(company_id, period) WHERE status <> 'void';

            CREATE TRIGGER payrun_frozen BEFORE UPDATE OF period, date, number, company_id ON payruns WHEN OLD.status <> 'draft' BEGIN SELECT RAISE(ABORT, 'Approved payroll cannot be changed'); END;

            CREATE TRIGGER payrun_no_delete BEFORE DELETE ON payruns WHEN OLD.status <> 'draft' BEGIN SELECT RAISE(ABORT, 'Only drafts can be deleted'); END;

            CREATE TABLE payslips (
              id INTEGER PRIMARY KEY, payrun_id INTEGER NOT NULL, company_id INTEGER NOT NULL, employee_id INTEGER NOT NULL,
              days INTEGER NOT NULL, employed INTEGER NOT NULL, absent_halves INTEGER NOT NULL, basic INTEGER NOT NULL, allowance INTEGER NOT NULL, bonus INTEGER NOT NULL DEFAULT 0, gross INTEGER NOT NULL,
              ssf_employee INTEGER NOT NULL, ssf_employer INTEGER NOT NULL, tax INTEGER NOT NULL, tax_auto INTEGER NOT NULL, tax_manual INTEGER NOT NULL DEFAULT 0, advance INTEGER NOT NULL DEFAULT 0, net INTEGER NOT NULL,
              UNIQUE (payrun_id, employee_id), FOREIGN KEY (company_id, payrun_id) REFERENCES payruns(company_id, id) ON DELETE CASCADE, FOREIGN KEY (company_id, employee_id) REFERENCES employees(company_id, id)
            ) STRICT;

            CREATE TRIGGER payslip_frozen BEFORE UPDATE ON payslips WHEN (SELECT status FROM payruns WHERE id = OLD.payrun_id) <> 'draft' BEGIN SELECT RAISE(ABORT, 'Approved payroll cannot be changed'); END;

            CREATE TRIGGER payslip_no_delete BEFORE DELETE ON payslips WHEN (SELECT status FROM payruns WHERE id = OLD.payrun_id) <> 'draft' BEGIN SELECT RAISE(ABORT, 'Approved payroll cannot be changed'); END;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS payslips');
        DB::statement('DROP TABLE IF EXISTS payruns');
        DB::statement('DROP TABLE IF EXISTS attendance');
        DB::statement('DROP TABLE IF EXISTS employees');
    }
};
