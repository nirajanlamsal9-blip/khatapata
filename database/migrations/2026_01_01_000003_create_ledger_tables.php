<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The ledger. The triggers refuse to post an unbalanced journal and freeze it afterwards.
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
            CREATE TABLE accounts (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id),
              code TEXT NOT NULL, name TEXT NOT NULL,
              type TEXT NOT NULL CHECK (type IN ('asset','liability','equity','income','expense')),
              subtype TEXT NOT NULL, system_key TEXT, bank_name TEXT, bank_account TEXT, active INTEGER NOT NULL DEFAULT 1,
              UNIQUE (company_id, id), UNIQUE (company_id, code), UNIQUE (company_id, system_key)
            ) STRICT;

            CREATE TABLE sequences (company_id INTEGER NOT NULL, kind TEXT NOT NULL, fy INTEGER NOT NULL, last INTEGER NOT NULL, PRIMARY KEY (company_id, kind, fy)) STRICT;

            CREATE TABLE journals (
              id INTEGER PRIMARY KEY, company_id INTEGER NOT NULL REFERENCES companies(id),
              date TEXT NOT NULL, kind TEXT NOT NULL, number TEXT NOT NULL, narration TEXT NOT NULL DEFAULT '',
              source_id INTEGER, reverses_id INTEGER UNIQUE, posted INTEGER NOT NULL DEFAULT 0,
              created_by INTEGER NOT NULL, created_at INTEGER NOT NULL, hash TEXT,
              UNIQUE (company_id, id), FOREIGN KEY (company_id, reverses_id) REFERENCES journals(company_id, id)
            ) STRICT;

            CREATE INDEX journals_date ON journals(company_id, date);

            CREATE INDEX journals_source ON journals(company_id, kind, source_id);

            CREATE TRIGGER journal_must_balance BEFORE UPDATE OF posted ON journals WHEN NEW.posted = 1 AND OLD.posted = 0
            BEGIN
              SELECT RAISE(ABORT, 'Journal does not balance') WHERE
                (SELECT count(*) FROM journal_lines WHERE journal_id = NEW.id) < 2 OR
                (SELECT sum(debit) - sum(credit) FROM journal_lines WHERE journal_id = NEW.id) <> 0;
            END;

            CREATE TRIGGER journal_frozen BEFORE UPDATE ON journals WHEN OLD.posted = 1 BEGIN SELECT RAISE(ABORT, 'Posted journals cannot be changed'); END;

            CREATE TRIGGER journal_no_delete BEFORE DELETE ON journals BEGIN SELECT RAISE(ABORT, 'Journals cannot be deleted'); END;

            CREATE TRIGGER journal_starts_unposted BEFORE INSERT ON journals WHEN NEW.posted <> 0 BEGIN SELECT RAISE(ABORT, 'Journals start unposted'); END;

            CREATE TABLE journal_lines (
              id INTEGER PRIMARY KEY, journal_id INTEGER NOT NULL, company_id INTEGER NOT NULL,
              account_id INTEGER NOT NULL, contact_id INTEGER,
              debit INTEGER NOT NULL DEFAULT 0 CHECK (debit >= 0), credit INTEGER NOT NULL DEFAULT 0 CHECK (credit >= 0), note TEXT,
              CHECK ((debit = 0) <> (credit = 0)),
              FOREIGN KEY (company_id, journal_id) REFERENCES journals(company_id, id),
              FOREIGN KEY (company_id, account_id) REFERENCES accounts(company_id, id),
              FOREIGN KEY (company_id, contact_id) REFERENCES contacts(company_id, id)
            ) STRICT;

            CREATE INDEX lines_account ON journal_lines(company_id, account_id);

            CREATE INDEX lines_journal ON journal_lines(journal_id);

            CREATE INDEX lines_contact ON journal_lines(company_id, contact_id);

            CREATE TRIGGER line_only_unposted BEFORE INSERT ON journal_lines WHEN (SELECT posted FROM journals WHERE id = NEW.journal_id) <> 0
            BEGIN SELECT RAISE(ABORT, 'Posted journals cannot be changed'); END;

            CREATE TRIGGER line_frozen BEFORE UPDATE ON journal_lines BEGIN SELECT RAISE(ABORT, 'Ledger lines cannot be changed'); END;

            CREATE TRIGGER line_no_delete BEFORE DELETE ON journal_lines BEGIN SELECT RAISE(ABORT, 'Ledger lines cannot be deleted'); END;

            CREATE TABLE bank_marks ( -- lines ticked off against the bank statement
              line_id INTEGER PRIMARY KEY REFERENCES journal_lines(id), company_id INTEGER NOT NULL, cleared_on TEXT NOT NULL, marked_by INTEGER NOT NULL
            ) STRICT;
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS bank_marks');
        DB::statement('DROP TABLE IF EXISTS journal_lines');
        DB::statement('DROP TABLE IF EXISTS journals');
        DB::statement('DROP TABLE IF EXISTS sequences');
        DB::statement('DROP TABLE IF EXISTS accounts');
    }
};
