<?php

namespace App\Services;

use App\Support\Db;
use App\Support\NepaliDate;

/** The figures on Home. */
class Dashboard
{
    private const REAL = "j.kind NOT IN ('transfer','reversal','opening') AND NOT EXISTS (SELECT 1 FROM journals r WHERE r.reverses_id=j.id)";

    public function __construct(private readonly Reports $reports, private readonly Ledger $ledger, private readonly Stock $stock) {}

    private function papers(int $co, string $types, string $return, string $from, string $to): int
    {
        return Db::one("SELECT coalesce(sum(CASE WHEN type='$return' THEN -total ELSE total END),0) t FROM documents WHERE company_id=? AND type IN ($types,'$return') AND status='approved' AND date BETWEEN ? AND ?", $co, $from, $to)['t'];
    }

    /** @param list<string>|null $rights the report groups this person may open, or null for no figures at all */
    public function show(int $co, ?array $rights): array
    {
        $today = NepaliDate::today();
        $fy = NepaliDate::fiscalYear($today);
        [$y, $m] = NepaliDate::parts(NepaliDate::toBs($today));
        $out = [
            'today' => $today, 'month' => NepaliDate::MONTHS[$m - 1]." $y", 'fy' => $fy['label'],
            'tasks' => Db::all("SELECT id, title, due_date FROM tasks WHERE company_id=? AND status<>'done' ORDER BY due_date IS NULL, due_date LIMIT 5", $co),
            'drafts' => Db::one("SELECT count(*) n FROM documents WHERE company_id=? AND status='draft'", $co)['n'],
        ];
        if ($rights === null) {
            return $out;
        }
        $months = NepaliDate::fiscalMonths($fy['startYear']);
        $month = NepaliDate::monthRange($y, $m);
        $yesterday = NepaliDate::addDays($today, -1);
        $both = fn (callable $f) => ['today' => $f($today, $today), 'yesterday' => $f($yesterday, $yesterday), 'month' => $f($month['start'], $today)];
        $sales = fn ($a, $b) => $this->papers($co, "'invoice'", 'credit_note', $a, $b);
        $purchase = fn ($a, $b) => $this->papers($co, "'bill','expense'", 'debit_note', $a, $b);
        $paid = fn (string $type) => fn ($a, $b) => Db::one("SELECT coalesce(sum(amount),0) t FROM payments WHERE company_id=? AND type=? AND status='approved' AND date BETWEEN ? AND ?", $co, $type, $a, $b)['t'];
        $trade = in_array('trade', $rights, true);

        $moves = $this->reports->movement($co, '0000', $today);
        $cash = [];
        foreach (Db::all("SELECT * FROM accounts WHERE company_id=? AND subtype IN ('cash','bank') ORDER BY code", $co) as $a) {
            if ($a['active'] || isset($moves[$a['id']])) {
                $cash[] = ['id' => $a['id'], 'name' => $a['name'], 'kind' => $a['subtype'], 'bank_name' => $a['bank_name'], 'bank_account' => $a['bank_account'], 'balance' => ($moves[$a['id']]['dr'] ?? 0) - ($moves[$a['id']]['cr'] ?? 0)];
            }
        }
        $flow = Db::one("SELECT coalesce(sum(l.debit),0) inn, coalesce(sum(l.credit),0) outt FROM journal_lines l JOIN journals j ON j.id=l.journal_id JOIN accounts a ON a.id=l.account_id WHERE l.company_id=? AND a.subtype IN ('cash','bank') AND ".self::REAL.' AND j.date BETWEEN ? AND ?', $co, $month['start'], $today);
        $items = fn (string $side) => array_map(fn ($r) => ['text' => $r['narration'] ?: $r['account'], 'amount' => $r['debit'] ?: $r['credit'], 'date' => $r['date'], 'link' => Reports::source($r)], Db::all("SELECT a.name account, l.debit, l.credit, j.narration, j.date, j.id, j.kind, j.source_id FROM journal_lines l JOIN journals j ON j.id=l.journal_id JOIN accounts a ON a.id=l.account_id
            WHERE l.company_id=? AND a.subtype IN ('cash','bank') AND l.$side>0 AND ".self::REAL.' AND j.date BETWEEN ? AND ? ORDER BY j.date DESC, j.id DESC LIMIT 5', $co, $month['start'], $today));
        $vat = $this->reports->vatFigures($co, $month['start'], $month['end']);
        $pl = in_array('profit', $rights, true) ? $this->reports->profitAndLoss($co, $fy['start'], $today) : null;
        $overdue = array_values(array_filter($this->reports->openDocs($co, "'invoice'", $today), fn ($d) => $d['due'] > 0 && ($d['due_date'] ?: $d['date']) < $today));
        $ever = fn (string $key) => $this->reports->openingOf($co, $this->ledger->sys($co, $key), null, '9999');

        return [
            ...$out, 'cash' => $cash,
            'khata' => ['in' => $flow['inn'], 'out' => $flow['outt'], 'ins' => $items('debit'), 'outs' => $items('credit')],
            'sales' => $trade ? $both($sales) : false, 'purchase' => $trade ? $both($purchase) : false, 'receipt' => $both($paid('receipt')), 'payment' => $both($paid('payment')),
            'receivable' => $ever('ar'), 'payable' => -$ever('ap'), 'vat' => ['output' => $vat['output'], 'input' => $vat['input'], 'net' => $vat['net']],
            'profit' => $pl ? ['income' => $pl['income'], 'gross' => $pl['gross'], 'net' => $pl['net']] : false,
            'overdue' => ['count' => count($overdue), 'amount' => array_sum(array_column($overdue, 'due')), 'list' => array_map(fn ($d) => ['id' => $d['id'], 'contact' => $d['contact'], 'number' => $d['number'], 'due' => $d['due'], 'days' => NepaliDate::diffDays($today, $d['due_date'] ?: $d['date'])], array_slice($overdue, 0, 5))],
            'low' => array_map(fn ($p) => ['id' => $p['id'], 'name' => $p['name'], 'qty' => $p['qty'], 'unit' => $p['unit']], array_slice($this->stock->low($co, $today), 0, 5)),
            'cheques' => Db::one("SELECT count(*) n FROM payments WHERE company_id=? AND status='approved' AND cheque_status='pending'", $co)['n'],
            'chart' => $trade ? array_map(fn ($x) => ['key' => $x['key'], 'label' => $x['label'], 'sales' => $sales($x['start'], $x['end']), 'purchase' => $purchase($x['start'], $x['end']), 'future' => $x['start'] > $today], $months) : false,
        ];
    }
}
