<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\NepaliDate;
use App\Support\Payslip;

/** Attendance by BS month, and the salary sheet worked out from it. */
class Payroll
{
    public function __construct(private readonly Ledger $ledger) {}

    /** 2083-09 -> its first and last day in AD, and its place in the fiscal year (Shrawan is 0). */
    private function month(string $period): array
    {
        if (! NepaliDate::isValidBs("$period-01")) {
            throw new Bad('Pick a month');
        }
        [$y, $m] = NepaliDate::parts($period);
        $range = NepaliDate::monthRange($y, $m);

        return [...$range, 'days' => NepaliDate::diffDays($range['end'], $range['start']) + 1, 'fy' => NepaliDate::fiscalYear($range['start'])['startYear'], 'at' => ($m + 8) % 12];
    }

    /** Salary accounts are ordinary ones the user may have renamed or removed, so make a missing one again. */
    private function account(int $co, string $code, string $name, string $type, string $subtype): int
    {
        $a = Db::one('SELECT id, type FROM accounts WHERE company_id=? AND code=?', $co, $code);
        if ($a && $a['type'] !== $type) {
            throw new Bad("Account $code is used for something else. Payroll needs it for $name");
        }

        return $a['id'] ?? Db::insert('accounts', ['company_id' => $co, 'code' => $code, 'name' => $name, 'type' => $type, 'subtype' => $subtype]);
    }

    /** Work out every slip of a draft again from staff details and attendance, keeping what was typed in. */
    private function fill(Ctx $ctx, int $id, string $period, array $typed = []): void
    {
        $co = $ctx->co;
        $M = $this->month($period);
        $months = NepaliDate::fiscalMonths($M['fy']);
        $staff = Db::all('SELECT * FROM employees WHERE company_id=? AND active=1 AND (join_date IS NULL OR join_date<=?) AND (left_date IS NULL OR left_date>=?) ORDER BY name', $co, $M['end'], $M['start']);
        if (! $staff) {
            throw new Bad('Nobody was on the payroll that month. Add your employees first');
        }
        Db::run('DELETE FROM payslips WHERE payrun_id=? AND company_id=?', $id, $co);
        $typed = array_column($typed, null, 'employee_id');
        foreach ($staff as $e) {
            $from = max($e['join_date'] ?? '', $M['start']);
            $to = min($e['left_date'] ?? '9999', $M['end']);
            $absent = Db::one("SELECT coalesce(sum(CASE status WHEN 'absent' THEN 2 WHEN 'half' THEN 1 ELSE 0 END),0) n FROM attendance WHERE company_id=? AND employee_id=? AND date BETWEEN ? AND ?", $co, $e['id'], $from, $to)['n'];
            // earlier months of this fiscal year, from approved payroll
            $past = Db::one("SELECT count(*) n, coalesce(sum(s.gross),0) gross, coalesce(sum(s.basic),0) basic, coalesce(sum(s.tax),0) tax FROM payslips s JOIN payruns p ON p.id=s.payrun_id WHERE s.company_id=? AND s.employee_id=? AND p.status='approved' AND p.period BETWEEN ? AND ? AND p.period<?", $co, $e['id'], $months[0]['key'], $months[11]['key'], $period);
            $before = count(array_filter(array_slice($months, 0, $M['at']), fn ($m) => ($e['join_date'] ?? '') <= $m['end']));
            $t = $typed[$e['id']] ?? [];
            $employed = NepaliDate::diffDays($to, $from) + 1;
            $slip = Payslip::make($e, $M['fy'], $M['days'], $employed, $absent, $t['bonus'] ?? 0, $t['advance'] ?? 0, $t['tax'] ?? null, [...$past, 'months_left' => 12 - $M['at'], 'months_missing' => max(0, $before - $past['n'])]);
            if ($slip['net'] < 0) {
                throw new Bad("{$e['name']}: the deductions are more than the salary");
            }
            Db::insert('payslips', ['payrun_id' => $id, 'company_id' => $co, 'employee_id' => $e['id'], 'days' => $M['days'], 'employed' => $employed, 'absent_halves' => $absent, ...$slip]);
        }
    }

    public function draft(Ctx $ctx, string $period, ?string $date = null): int
    {
        return Db::tx(function () use ($ctx, $period, $date) {
            $M = $this->month($period);
            $today = NepaliDate::today();
            if ($M['start'] > $today) {
                throw new Bad('That month has not started yet');
            }
            if (Db::one("SELECT 1 x FROM payruns WHERE company_id=? AND period=? AND status<>'void'", $ctx->co, $period)) {
                throw new Bad('Payroll for that month already exists');
            }
            $id = Db::insert('payruns', ['company_id' => $ctx->co, 'period' => $period, 'date' => $date ?? min($M['end'], $today), 'created_by' => $ctx->uid, 'created_at' => Clock::ms()]);
            $this->fill($ctx, $id, $period);
            Db::audit($ctx, 'Payroll drafted', $period);

            return $id;
        });
    }

    private function open(Ctx $ctx, int $id): array
    {
        $r = Db::own('payruns', $id, $ctx->co, 'That payroll');

        return $r['status'] === 'draft' ? $r : throw new Bad('Approved payroll cannot be changed. Cancel it and make a new one');
    }

    private function live(Ctx $ctx, int $id): array
    {
        $r = Db::own('payruns', $id, $ctx->co, 'That payroll');

        return $r['status'] === 'approved' ? $r : throw new Bad('Approve the payroll first');
    }

    public function save(Ctx $ctx, int $id, string $date, array $slips): void
    {
        Db::tx(function () use ($ctx, $id, $date, $slips) {
            $r = $this->open($ctx, $id);
            Db::run('UPDATE payruns SET date=? WHERE id=?', $date, $id);
            $this->fill($ctx, $id, $r['period'], $slips);
        });
    }

    public function delete(Ctx $ctx, int $id): void
    {
        Db::tx(function () use ($ctx, $id) {
            $r = $this->open($ctx, $id);
            Db::run('DELETE FROM payruns WHERE id=? AND company_id=?', $id, $ctx->co);
            Db::audit($ctx, 'Payroll draft deleted', $r['period']);
        });
    }

    public function get(int $co, int $id): array
    {
        $r = Db::own('payruns', $id, $co, 'That payroll');

        return [
            ...$r, 'slips' => Db::all('SELECT s.*, e.name, e.post, e.pan, e.ssf, e.ssf_no, e.bank_name, e.bank_account FROM payslips s JOIN employees e ON e.id=s.employee_id WHERE s.payrun_id=? AND s.company_id=? ORDER BY e.name', $id, $co),
            'paid_on' => $r['pay_journal_id'] ? Db::one('SELECT date FROM journals WHERE id=?', $r['pay_journal_id'])['date'] : null,
        ];
    }

    private function totals(int $co, int $id): array
    {
        return Db::one('SELECT coalesce(sum(gross),0) gross, coalesce(sum(ssf_employee),0) se, coalesce(sum(ssf_employer),0) sr, coalesce(sum(tax),0) tax, coalesce(sum(advance),0) advance, coalesce(sum(net),0) net FROM payslips WHERE payrun_id=? AND company_id=?', $id, $co);
    }

    private function salaryPayable(int $co): int
    {
        return $this->account($co, '2310', 'Salary payable', 'liability', 'current_liability');
    }

    public function approve(Ctx $ctx, int $id): void
    {
        Db::tx(function () use ($ctx, $id) {
            $co = $ctx->co;
            $r = $this->open($ctx, $id);
            $t = $this->totals($co, $id);
            if (! $t['gross']) {
                throw new Bad('There is nothing to pay');
            }
            if ($r['date'] < $this->month($r['period'])['start']) {
                throw new Bad('The entry date is before that month');
            }
            $number = $this->ledger->nextNumber($co, 'payroll', $r['date']);
            $journal = $this->ledger->post($ctx, ['date' => $r['date'], 'kind' => 'payroll', 'number' => $number, 'source_id' => $id, 'narration' => "Salaries for {$r['period']} BS", 'lines' => [
                ['account_id' => $this->account($co, '6020', 'Salaries and allowances', 'expense', 'expense'), 'debit' => $t['gross'] + $t['sr']],
                ['account_id' => $this->account($co, '2320', 'SSF and PF payable', 'liability', 'current_liability'), 'credit' => $t['se'] + $t['sr']],
                ['account_id' => $this->ledger->sys($co, 'tds_payable'), 'credit' => $t['tax']],
                ['account_id' => $this->account($co, '1450', 'Staff advances', 'asset', 'current_asset'), 'credit' => $t['advance']],
                ['account_id' => $this->salaryPayable($co), 'credit' => $t['net']],
            ]]);
            Db::run("UPDATE payruns SET number=?, journal_id=?, status='approved' WHERE id=?", $number, $journal, $id);
            Db::audit($ctx, 'Payroll approved', "$number, {$r['period']}");
        });
    }

    public function pay(Ctx $ctx, int $id, int $account_id, string $date): void
    {
        Db::tx(function () use ($ctx, $id, $account_id, $date) {
            $r = $this->live($ctx, $id);
            $a = Db::own('accounts', $account_id, $ctx->co, 'Bank or cash account');
            $net = $this->totals($ctx->co, $id)['net'];
            if ($r['pay_journal_id']) {
                throw new Bad('These salaries are already paid');
            }
            if (! in_array($a['subtype'], ['bank', 'cash'], true)) {
                throw new Bad('Pick a bank or cash account');
            }
            if ($date < $r['date']) {
                throw new Bad('The payment cannot be dated before the payroll');
            }
            if (! $net) {
                throw new Bad('There is nothing left to pay');
            }
            $journal = $this->ledger->post($ctx, ['date' => $date, 'kind' => 'payroll_payment', 'source_id' => $id, 'narration' => "Salaries paid for {$r['period']} BS", 'lines' => [['account_id' => $this->salaryPayable($ctx->co), 'debit' => $net], ['account_id' => $a['id'], 'credit' => $net]]]);
            Db::run('UPDATE payruns SET pay_journal_id=? WHERE id=?', $journal, $id);
            Db::audit($ctx, 'Salaries paid', $r['number']);
        });
    }

    /** Takes back the newest step: first the payment, then the payroll itself. Says which. */
    public function void(Ctx $ctx, int $id, string $reason): string
    {
        return Db::tx(function () use ($ctx, $id, $reason) {
            $r = $this->live($ctx, $id);
            if ($r['pay_journal_id']) {
                $this->ledger->reverse($ctx, $r['pay_journal_id'], $reason);
                Db::run('UPDATE payruns SET pay_journal_id=NULL WHERE id=?', $id);
                Db::audit($ctx, 'Salary payment cancelled', "{$r['number']}: $reason");

                return 'payment';
            }
            $last = NepaliDate::fiscalMonths($this->month($r['period'])['fy'])[11]['key'];
            if ($later = Db::one("SELECT period FROM payruns WHERE company_id=? AND status='approved' AND period>? AND period<=? ORDER BY period LIMIT 1", $ctx->co, $r['period'], $last)) {
                throw new Bad("Payroll for {$later['period']} was worked out from this one. Cancel that first");
            }
            $this->ledger->reverse($ctx, $r['journal_id'], $reason);
            Db::run("UPDATE payruns SET status='void', void_reason=? WHERE id=?", $reason, $id);
            Db::audit($ctx, 'Payroll cancelled', "{$r['number']}: $reason");

            return 'payroll';
        });
    }

    public function all(int $co): array
    {
        return Db::all('SELECT r.*, count(s.id) people, coalesce(sum(s.gross),0) gross, coalesce(sum(s.net),0) net, coalesce(sum(s.tax),0) tax, coalesce(sum(s.ssf_employee+s.ssf_employer),0) ssf FROM payruns r LEFT JOIN payslips s ON s.payrun_id=r.id WHERE r.company_id=? GROUP BY r.id ORDER BY r.period DESC, r.id DESC', $co);
    }

    private function closed(int $co, string $period): bool
    {
        return (bool) Db::one("SELECT 1 x FROM payruns WHERE company_id=? AND period=? AND status='approved'", $co, $period);
    }

    public function attendance(int $co, string $period): array
    {
        $M = $this->month($period);
        $year = NepaliDate::fiscalYearOf($M['fy']);

        return [
            'period' => $period, 'start' => $M['start'], 'days' => $M['days'], 'locked' => $this->closed($co, $period),
            'staff' => Db::all("SELECT e.id, e.name, e.post, e.join_date, e.left_date, e.leave_days, (SELECT count(*) FROM attendance a WHERE a.employee_id=e.id AND a.status='leave' AND a.date BETWEEN ? AND ?) leave_taken FROM employees e WHERE e.company_id=? AND e.active=1 AND (e.join_date IS NULL OR e.join_date<=?) AND (e.left_date IS NULL OR e.left_date>=?) ORDER BY e.name", $year['start'], $year['end'], $co, $M['end'], $M['start']),
            'marks' => Db::all('SELECT employee_id, date, status FROM attendance WHERE company_id=? AND date BETWEEN ? AND ?', $co, $M['start'], $M['end']),
        ];
    }

    /** Only days that are not a normal present day are written, so no status means present. */
    public function mark(Ctx $ctx, int $employee_id, string $date, ?string $status): void
    {
        $e = Db::own('employees', $employee_id, $ctx->co, 'That employee');
        $today = NepaliDate::today();
        if ($date > ((int) $today + 1).substr($today, 4)) {
            throw new Bad('That date is too far ahead');
        }
        if (($e['join_date'] && $date < $e['join_date']) || ($e['left_date'] && $date > $e['left_date'])) {
            throw new Bad("{$e['name']} was not working here that day");
        }
        if ($this->closed($ctx->co, substr(NepaliDate::toBs($date), 0, 7))) {
            throw new Bad('Payroll for that month is approved, so its attendance is closed');
        }
        if ($status) {
            Db::run('INSERT INTO attendance VALUES (?,?,?,?) ON CONFLICT (employee_id, date) DO UPDATE SET status=excluded.status', $ctx->co, $e['id'], $date, $status);
        } else {
            Db::run('DELETE FROM attendance WHERE employee_id=? AND company_id=? AND date=?', $e['id'], $ctx->co, $date);
        }
    }
}
