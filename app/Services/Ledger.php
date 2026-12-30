<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\NepaliDate;

class Ledger
{
    private const PREFIX = [
        'invoice' => 'INV', 'credit_note' => 'CN', 'quotation' => 'QT', 'sales_order' => 'SO', 'purchase_order' => 'PO', 'bill' => 'PB', 'expense' => 'EX', 'debit_note' => 'DN',
        'receipt' => 'RV', 'payment' => 'PV', 'journal' => 'JV', 'transfer' => 'CT', 'quick_payment' => 'QP', 'quick_receipt' => 'QR', 'opening' => 'OB', 'adjustment' => 'IA', 'stock_transfer' => 'WT', 'reversal' => 'REV',
        'production' => 'MO', 'work_order' => 'WO', 'payroll' => 'PR', 'payroll_payment' => 'SP',
    ];

    /** Next number in an unbroken series that restarts each fiscal year, e.g. INV-2083/84-00001 */
    public function nextNumber(int $co, string $kind, string $date): string
    {
        $fy = NepaliDate::fiscalYear($date);
        $n = Db::tx(function () use ($co, $kind, $fy) { // the write lock is held between the two, so no number is given twice
            Db::run('INSERT INTO sequences VALUES (?,?,?,1) ON CONFLICT (company_id, kind, fy) DO UPDATE SET last=last+1', $co, $kind, $fy['startYear']);

            return Db::one('SELECT last FROM sequences WHERE company_id=? AND kind=? AND fy=?', $co, $kind, $fy['startYear'])['last'];
        });

        return sprintf('%s-%s-%05d', self::PREFIX[$kind], $fy['label'], $n);
    }

    public function assertOpen(int $co, string $date): void
    {
        if (! NepaliDate::isValidAd($date)) {
            throw new Bad('Pick a valid date');
        }
        ['lock_date' => $lock, 'start_date' => $start] = Db::one('SELECT lock_date, start_date FROM companies WHERE id=?', $co);
        if ($start && $date < $start) {
            throw new Bad('That is before your accounting start date. Use a later date, or change the start date in Organization settings');
        }
        if ($lock && $date <= $lock) {
            throw new Bad('The books are closed for that date. Use a later date, or reopen the period in Organization settings');
        }
    }

    /** The id of an account the app itself uses, such as 'ar' or 'vat_out'. */
    public function sys(int $co, string $key): int
    {
        return Db::one('SELECT id FROM accounts WHERE company_id=? AND system_key=?', $co, $key)['id'];
    }

    /**
     * The only way anything reaches the ledger. Zero lines are dropped, and the database itself refuses to post
     * if debits and credits differ.
     *
     * @param  array  $entry  date, kind, lines, and maybe number, narration, source_id, reverses_id.
     *                        Each line has account_id and maybe contact_id, debit, credit, note.
     */
    public function post(Ctx $ctx, array $entry): int
    {
        $entry += ['number' => null, 'narration' => '', 'source_id' => null, 'reverses_id' => null];

        return Db::tx(function () use ($ctx, $entry) {
            $this->assertOpen($ctx->co, $entry['date']);
            $lines = [];
            foreach ($entry['lines'] as $l) {
                // a negative amount on one side is a positive amount on the other
                $n = ($l['debit'] ?? 0) - ($l['credit'] ?? 0);
                if ($n) {
                    $lines[] = ['account_id' => $l['account_id'], 'contact_id' => $l['contact_id'] ?? null, 'note' => $l['note'] ?? null, 'debit' => max($n, 0), 'credit' => max(-$n, 0)];
                }
            }
            if (count($lines) < 2) {
                throw new Bad('Enter at least one debit and one credit');
            }
            if (array_sum(array_column($lines, 'debit')) !== array_sum(array_column($lines, 'credit'))) {
                throw new Bad('Debit and credit totals must match');
            }
            $journal = [
                'company_id' => $ctx->co, 'date' => $entry['date'], 'kind' => $entry['kind'], 'number' => $entry['number'] ?? $this->nextNumber($ctx->co, $entry['kind'], $entry['date']),
                'narration' => $entry['narration'], 'source_id' => $entry['source_id'], 'reverses_id' => $entry['reverses_id'],
            ];
            $previous = Db::one('SELECT hash FROM journals WHERE company_id=? ORDER BY id DESC LIMIT 1', $ctx->co)['hash'] ?? '';
            $id = Db::insert('journals', $journal + ['created_by' => $ctx->uid, 'created_at' => Clock::ms(), 'hash' => $this->seal($previous, $journal, $lines)]);
            foreach ($lines as $l) {
                Db::insert('journal_lines', $l + ['journal_id' => $id, 'company_id' => $ctx->co]);
            }
            Db::run('UPDATE journals SET posted=1 WHERE id=?', $id);

            return $id;
        });
    }

    /** Cancel a journal by posting its mirror image on the same date. History stays. */
    public function reverse(Ctx $ctx, int $id, string $reason, array $extra = []): int
    {
        $j = Db::own('journals', $id, $ctx->co, 'That entry');
        if (Db::one('SELECT 1 x FROM journals WHERE reverses_id=?', $id)) {
            throw new Bad('That entry is already cancelled');
        }
        if (Db::one('SELECT 1 x FROM bank_marks b JOIN journal_lines l ON l.id=b.line_id WHERE l.journal_id=?', $id)) {
            throw new Bad('That entry is matched to a bank statement. Unmatch it first');
        }
        $lines = array_map(
            fn ($l) => ['account_id' => $l['account_id'], 'contact_id' => $l['contact_id'], 'debit' => $l['credit'], 'credit' => $l['debit']],
            Db::all('SELECT * FROM journal_lines WHERE journal_id=?', $id)
        );

        return $this->post($ctx, ['date' => $j['date'], 'kind' => 'reversal', 'narration' => "Cancels {$j['number']}: $reason", 'source_id' => $j['source_id'], 'reverses_id' => $id, 'lines' => [...$lines, ...$extra]]);
    }

    /** Each entry is sealed together with the seal of the one before it. */
    private function seal(string $previous, array $j, array $lines): string
    {
        return hash('sha256', json_encode([
            $previous, $j['company_id'], $j['date'], $j['kind'], $j['number'], $j['source_id'], $j['reverses_id'],
            array_map(fn ($l) => [$l['account_id'], $l['contact_id'], $l['debit'], $l['credit']], $lines),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /** Works out every seal again. Any row edited behind the app's back breaks the chain; returns its number. */
    public function verifyChain(int $co): ?string
    {
        $lines = [];
        foreach (Db::all('SELECT * FROM journal_lines WHERE company_id=? ORDER BY id', $co) as $l) {
            $lines[$l['journal_id']][] = $l;
        }
        $previous = '';
        foreach (Db::all('SELECT * FROM journals WHERE company_id=? ORDER BY id', $co) as $j) {
            if ($this->seal($previous, $j, $lines[$j['id']] ?? []) !== $j['hash']) {
                return $j['number'];
            }
            $previous = $j['hash'];
        }

        return null;
    }

    /** Debit minus credit of one account, optionally for one contact and up to a date. */
    public function balance(int $co, int $account, ?int $contact = null, string $to = '9999'): int
    {
        return Db::one('SELECT coalesce(sum(l.debit-l.credit),0) b FROM journal_lines l JOIN journals j ON j.id=l.journal_id
            WHERE l.company_id=? AND l.account_id=? AND (? IS NULL OR l.contact_id=?) AND j.date<=?', $co, $account, $contact, $contact, $to)['b'];
    }
}
