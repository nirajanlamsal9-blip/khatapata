<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Support\Calc;
use App\Support\Db;
use App\Support\NepaliDate;

/**
 * Every report, as columns and rows for the report screen.
 *
 * $q holds from and to, and maybe account_id, contact_id, product_id, warehouse_id and by.
 * A row's _link opens what it came from; _kind marks a heading or a total.
 */
class Reports
{
    private const KINDS = ['invoice' => 'Invoice', 'credit_note' => 'Credit note', 'bill' => 'Purchase bill', 'expense' => 'Expense', 'debit_note' => 'Debit note', 'receipt' => 'Receipt', 'payment' => 'Payment', 'journal' => 'Journal', 'transfer' => 'Cash transfer', 'quick_payment' => 'Quick payment', 'quick_receipt' => 'Quick receipt', 'opening' => 'Opening balance', 'adjustment' => 'Stock adjustment', 'reversal' => 'Cancellation', 'production' => 'Production', 'payroll' => 'Payroll', 'payroll_payment' => 'Salary payment'];

    private const SUBTYPES = ['cash' => 'Cash', 'bank' => 'Bank', 'current_asset' => 'Other current assets', 'fixed_asset' => 'Fixed assets', 'receivable' => 'Receivables', 'inventory' => 'Inventory', 'tax' => 'Duties and taxes', 'current_liability' => 'Current liabilities', 'loan' => 'Loans', 'payable' => 'Payables', 'equity' => 'Equity', 'income' => 'Sales and income', 'other_income' => 'Other income', 'cogs' => 'Cost of sales', 'expense' => 'Operating expenses', 'depreciation' => 'Depreciation', 'finance' => 'Finance costs', 'income_tax' => 'Income tax'];

    private const TYPES = ['asset' => 'Assets', 'liability' => 'Liabilities', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expenses'];

    private const METHODS = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'cheque' => 'Cheque', 'fonepay' => 'Fonepay', 'esewa' => 'eSewa', 'khalti' => 'Khalti', 'card' => 'Card'];

    private const AGES = ['cur' => 'Not due yet', 'b0' => '1–30 days', 'b30' => '31–60 days', 'b60' => '61–90 days', 'b90' => '91+ days'];

    /** sales are invoices less credit notes; purchases are bills and expenses less debit notes */
    private const SIDES = ['sales' => ["'invoice','credit_note'", 'credit_note', 'Customer', 'Net sales'], 'purchase' => ["'bill','expense','debit_note'", 'debit_note', 'Supplier', 'Net purchase']];

    private const SUMS = ['gross', 'disc', 'net', 'vat', 'total'];

    private const GROUP = '(SELECT name FROM contact_groups g WHERE g.id=c.group_id)';

    private const BEGIN = '0000';

    /** key => title, what must be picked first ('warehouse?' may be left out), who may open it */
    private const LIST = [
        'transactions' => ['Transaction list'], 'journal' => ['Journal report'], 'gl-summary' => ['General ledger summary'], 'gl-detail' => ['Detail general ledger', ['account']], 'gl-master' => ['GL master report'],
        'trial-balance' => ['Trial balance'], 'income-statement' => ['Income statement'], 'balance-sheet' => ['Balance sheet'], 'cash-flow' => ['Cash flow summary'], 'day-book' => ['Day book'],
        'customer-summary' => ['Customer receivable summary'], 'customer-ageing' => ['Customer ageing summary'], 'invoice-age' => ['Invoice age'], 'customer-statement' => ['Customer statement', ['customer']], 'receipt-matching' => ['Customer payment allocation'],
        'supplier-summary' => ['Supplier payable summary'], 'supplier-ageing' => ['Supplier ageing summary'], 'bill-age' => ['Purchase bill age'], 'supplier-statement' => ['Supplier statement', ['supplier']], 'payment-matching' => ['Supplier payment allocation'],
        'sales-by-customer' => ['Sales by customer'], 'sales-by-item' => ['Sales by item'], 'sales-by-customer-monthly' => ['Sales by customer, monthly'], 'sales-by-item-monthly' => ['Sales by item, monthly'], 'sales-master' => ['Sales master report'], 'sales-summary' => ['Sales summary by day'],
        'purchase-by-supplier' => ['Purchase by supplier'], 'purchase-by-item' => ['Purchase by item'], 'purchase-by-supplier-monthly' => ['Purchase by supplier, monthly'], 'purchase-by-item-monthly' => ['Purchase by item, monthly'], 'purchase-master' => ['Purchase master report'],
        'sales-register' => ['Sales register'], 'sales-return-register' => ['Sales return register'], 'purchase-register' => ['Purchase register'], 'purchase-return-register' => ['Purchase return register'],
        'vat-summary' => ['VAT summary'], 'tds' => ['TDS report'], 'annex-13' => ['Annex 13'], 'annex-5' => ['Annex 5 materialised view'],
        'inventory-position' => ['Inventory position', ['warehouse?']], 'inventory-ageing' => ['Inventory ageing'], 'inventory-movement' => ['Inventory movement'], 'inventory-ledger' => ['Inventory ledger', ['product']], 'product-profitability' => ['Product profitability'], 'inventory-master' => ['Inventory master report'],
        'net-trading-assets' => ['Net trading assets'], 'exceptions' => ['Exceptions and integrity'], 'ratios' => ['Ratio analysis'],
        'activity-log' => ['Activity log', [], 'admin'], 'user-log' => ['User log', [], 'admin'],
    ];

    public function __construct(private readonly Ledger $ledger, private readonly Stock $stock) {}

    /** The right a person needs to open a report. */
    public static function capability(string $key): string
    {
        return self::LIST[$key][2] ?? 'reports';
    }

    public function run(int $co, string $key, array $q): array
    {
        [$title, $needs] = (self::LIST[$key] ?? throw new Bad('That report does not exist', 404)) + [1 => []];
        $param = ['account' => 'account_id', 'customer' => 'contact_id', 'supplier' => 'contact_id', 'product' => 'product_id'];
        foreach ($needs as $need) {
            if ($key !== 'gl-detail' && isset($param[$need]) && empty($q[$param[$need]])) {
                return ['title' => $title, 'needs' => $needs, 'columns' => [], 'rows' => [], 'pick' => $need];
            }
        }
        $asOf = ['asOf' => true];

        return ['title' => $title, 'needs' => $needs, ...match ($key) {
            'transactions' => $this->transactions($co, $q),
            'day-book' => $asOf + $this->transactions($co, ['from' => $q['to']] + $q),
            'journal' => $this->journal($co, $q),
            'gl-summary' => $this->ledgerSummary($co, $q),
            'gl-detail' => $this->ledgerDetail($co, $q),
            'gl-master' => $this->ledgerMaster($co, $q),
            'trial-balance' => $this->trialBalance($co, $q),
            'income-statement' => $this->incomeStatement($co, $q),
            'balance-sheet' => $this->balanceSheetReport($co, $q),
            'cash-flow' => $this->cashFlow($co, $q),
            'customer-summary' => $this->partySummary($co, 'ar', $q),
            'supplier-summary' => $this->partySummary($co, 'ap', $q),
            'customer-ageing' => $asOf + $this->ageing($co, 'ar', $q),
            'supplier-ageing' => $asOf + $this->ageing($co, 'ap', $q),
            'invoice-age' => $asOf + $this->billAge($co, "'invoice'", $q),
            'bill-age' => $asOf + $this->billAge($co, "'bill','expense'", $q),
            'customer-statement' => $this->statement($co, 'ar', $q),
            'supplier-statement' => $this->statement($co, 'ap', $q),
            'receipt-matching' => $this->matching($co, 'receipt', $q),
            'payment-matching' => $this->matching($co, 'payment', $q),
            'sales-by-customer' => $this->grouped($co, 'sales', $q, false),
            'sales-by-item' => $this->grouped($co, 'sales', $q, true),
            'purchase-by-supplier' => $this->grouped($co, 'purchase', $q, false),
            'purchase-by-item' => $this->grouped($co, 'purchase', $q, true),
            'sales-by-customer-monthly' => $this->monthly($co, 'sales', $q, false),
            'sales-by-item-monthly' => $this->monthly($co, 'sales', $q, true),
            'purchase-by-supplier-monthly' => $this->monthly($co, 'purchase', $q, false),
            'purchase-by-item-monthly' => $this->monthly($co, 'purchase', $q, true),
            'sales-master' => $this->master($co, 'sales', $q),
            'purchase-master' => $this->master($co, 'purchase', $q),
            'sales-summary' => $this->salesByDay($co, $q),
            'sales-register' => $this->salesRegister($co, 'invoice', $q),
            'sales-return-register' => $this->salesRegister($co, 'credit_note', $q),
            'purchase-register' => $this->purchaseRegister($co, "'bill','expense'", $q, false),
            'purchase-return-register' => $this->purchaseRegister($co, "'debit_note'", $q, true),
            'vat-summary' => $this->vatSummary($co, $q),
            'tds' => $this->tds($co, $q),
            'annex-13' => $this->annex13($co, $q),
            'annex-5' => $this->annex5($co, $q),
            'inventory-position' => $this->stockPosition($co, $q),
            'inventory-ageing' => $this->stockAgeing($co, $q),
            'inventory-movement' => $this->stockMovement($co, $q),
            'inventory-ledger' => $this->stockLedger($co, $q),
            'product-profitability' => $this->profitability($co, $q),
            'inventory-master' => $this->stockMaster($co, $q),
            'net-trading-assets' => $this->tradingAssets($co, $q),
            'exceptions' => ['noDates' => true, 'structured' => true, 'columns' => [$this->text('check', 'Check'), $this->col('result', 'Result', 'status'), $this->text('finding', 'Finding')], 'rows' => $this->integrity($co)],
            'ratios' => $this->ratios($co, $q),
            'activity-log' => $this->activity($co, $q),
            'user-log' => $this->logins($co, $q),
        }];
    }

    // ---------- columns and small helpers

    private function col(string $key, string $label, string $type = 'text', array $extra = []): array
    {
        return ['key' => $key, 'label' => $label, 'type' => $type, ...$extra];
    }

    private function text(string $key, string $label): array
    {
        return $this->col($key, $label);
    }

    private function money(string $key, string $label): array
    {
        return $this->col($key, $label, 'money');
    }

    private function qty(string $key, string $label): array
    {
        return $this->col($key, $label, 'qty');
    }

    private function date(string $key = 'date', string $label = 'Date'): array
    {
        return $this->col($key, $label, 'date');
    }

    /** A column with a filter. 1 is always on the bar, 2 sits behind "More filters". */
    private function pick(string $key, string $label, int $filter = 1): array
    {
        return $this->col($key, $label, 'text', ['filter' => $filter]);
    }

    private function sum(array $rows, string $key): int|float
    {
        return array_sum(array_column($rows, $key));
    }

    private function totals(array $rows, string ...$keys): array
    {
        return array_combine($keys, array_map(fn ($k) => $this->sum($rows, $k), $keys));
    }

    public static function kindName(string $kind): string
    {
        return self::KINDS[$kind] ?? $kind;
    }

    private function moveName(string $kind): string
    {
        return $kind === 'transfer' ? 'Warehouse transfer' : self::kindName($kind);
    }

    /** Where a ledger line came from. */
    public static function source(array $l): string
    {
        return match (true) {
            in_array($l['kind'], ['receipt', 'payment'], true) => "/payment/{$l['source_id']}",
            in_array($l['kind'], ['invoice', 'credit_note', 'bill', 'expense', 'debit_note'], true) => "/paper/{$l['source_id']}",
            default => '/journal/'.($l['journal_id'] ?? $l['id']),
        };
    }

    private function round(float $n): int
    {
        return (int) floor($n + 0.5);
    }

    /** The same day one BS year earlier, or null before the calendar starts. */
    private function yearBefore(string $ad): ?string
    {
        [$y, $m, $d] = NepaliDate::parts(NepaliDate::toBs($ad));

        return $y <= NepaliDate::MIN_BS ? null : NepaliDate::toAd(NepaliDate::iso($y - 1, $m, min($d, NepaliDate::daysInMonth($y - 1, $m))));
    }

    // ---------- building blocks

    /** @return array<int, array{id: int, dr: int, cr: int}> movement per account between two dates */
    public function movement(int $co, string $from, string $to): array
    {
        return array_column(Db::all('SELECT l.account_id id, sum(l.debit) dr, sum(l.credit) cr FROM journal_lines l JOIN journals j ON j.id=l.journal_id WHERE l.company_id=? AND j.date BETWEEN ? AND ? GROUP BY l.account_id', $co, $from, $to), null, 'id');
    }

    private function net(array $movement, int $account): int
    {
        return ($movement[$account]['dr'] ?? 0) - ($movement[$account]['cr'] ?? 0);
    }

    /** Income minus expense between two dates. */
    private function profit(int $co, string $from, string $to): int
    {
        return Db::one("SELECT coalesce(sum(l.credit-l.debit),0) p FROM journal_lines l JOIN journals j ON j.id=l.journal_id JOIN accounts a ON a.id=l.account_id WHERE l.company_id=? AND a.type IN ('income','expense') AND j.date BETWEEN ? AND ?", $co, $from, $to)['p'];
    }

    private function accounts(int $co): array
    {
        return Db::all('SELECT * FROM accounts WHERE company_id=? ORDER BY code', $co);
    }

    private function trialRows(int $co, string $from, string $to): array
    {
        $fy = NepaliDate::fiscalYear($from)['start'];
        $eve = NepaliDate::addDays($from, -1);
        $ever = $this->movement($co, self::BEGIN, $eve);
        $year = $this->movement($co, $fy, $eve);
        $now = $this->movement($co, $from, $to);
        $prior = $this->profit($co, self::BEGIN, NepaliDate::addDays($fy, -1));
        $rows = [];
        foreach ($this->accounts($co) as $a) {
            $open = $this->net(in_array($a['type'], ['income', 'expense'], true) ? $year : $ever, $a['id']);
            if ($a['system_key'] === 'retained') {
                $open -= $prior;
            }
            if (! $open && ! isset($now[$a['id']])) {
                continue;
            }
            $m = $now[$a['id']] ?? ['dr' => 0, 'cr' => 0];
            $close = $open + $m['dr'] - $m['cr'];
            $rows[] = ['id' => $a['id'], 'code' => $a['code'], 'account' => $a['name'], 'type' => self::TYPES[$a['type']], 'sub' => self::SUBTYPES[$a['subtype']] ?? $a['subtype'], 'open_dr' => max($open, 0), 'open_cr' => max(-$open, 0), 'debit' => $m['dr'], 'credit' => $m['cr'], 'close_dr' => max($close, 0), 'close_cr' => max(-$close, 0), '_link' => "/reports/gl-detail?account_id={$a['id']}"];
        }

        return $rows;
    }

    private function ledgerLines(int $co, string $from, string $to, int $account, ?int $contact = null): array
    {
        return Db::all('SELECT l.*, j.date, j.number, j.kind, j.narration, j.source_id, c.name contact FROM journal_lines l JOIN journals j ON j.id=l.journal_id LEFT JOIN contacts c ON c.id=l.contact_id
            WHERE l.company_id=? AND l.account_id=? AND (? IS NULL OR l.contact_id=?) AND j.date BETWEEN ? AND ? ORDER BY j.date, j.id, l.id', $co, $account, $contact, $contact, $from, $to);
    }

    public function openingOf(int $co, int $account, ?int $contact, string $from, string $start = self::BEGIN): int
    {
        return Db::one('SELECT coalesce(sum(l.debit-l.credit),0) b FROM journal_lines l JOIN journals j ON j.id=l.journal_id
            WHERE l.company_id=? AND l.account_id=? AND (? IS NULL OR l.contact_id=?) AND j.date>=? AND j.date<?', $co, $account, $contact, $contact, $start, $from)['b'];
    }

    /** Unpaid amount of each bill as things stood on a date. */
    public function openDocs(int $co, string $types, string $to): array
    {
        return array_values(array_filter(Db::all('SELECT d.id, d.number, d.type, d.date, d.due_date, d.reference, d.payable, d.contact_id, c.name contact, '.self::GROUP." grp, c.phone, d.payable
              - coalesce((SELECT sum(a.amount) FROM allocations a JOIN payments p ON p.id=a.payment_id WHERE a.document_id=d.id AND p.date<=?),0)
              - coalesce((SELECT sum(n.payable) FROM documents n WHERE n.ref_doc_id=d.id AND n.status='approved' AND n.date<=?),0) due
            FROM documents d JOIN contacts c ON c.id=d.contact_id WHERE d.company_id=? AND d.type IN ($types) AND d.status='approved' AND d.date<=? ORDER BY d.date", $to, $to, $co, $to), fn ($d) => $d['due'] !== 0));
    }

    private function bucket(int $days): string
    {
        return match (true) {
            $days <= 0 => 'cur', $days <= 30 => 'b0', $days <= 60 => 'b30', $days <= 90 => 'b60', default => 'b90',
        };
    }

    public function vatFigures(int $co, string $from, string $to): array
    {
        $of = fn ($types) => Db::one("SELECT coalesce(sum(taxable),0) taxable, coalesce(sum(exempt),0) exempt, coalesce(sum(zero),0) zero, coalesce(sum(vat),0) vat FROM documents WHERE company_id=? AND type IN ($types) AND status='approved' AND date BETWEEN ? AND ?", $co, $from, $to);
        [$s, $sr, $p, $pr] = array_map($of, ["'invoice'", "'credit_note'", "'bill','expense'", "'debit_note'"]);
        $output = $s['vat'] - $sr['vat'];
        $input = $p['vat'] - $pr['vat'];

        return ['s' => $s, 'sr' => $sr, 'p' => $p, 'pr' => $pr, 'output' => $output, 'input' => $input, 'net' => $output - $input];
    }

    // ---------- accounting

    private function transactions(int $co, array $q): array
    {
        $rows = array_map(fn ($j) => [
            'date' => $j['date'], 'kind' => self::kindName($j['kind']), 'number' => $j['number'], 'reference' => $j['reference'], 'contact' => $j['contact'], 'bank' => $j['bank'], 'status' => $j['cancelled'] ? 'Cancelled' : 'Approved',
            'amount' => $j['amount'], 'user' => $j['maker'], 'approved' => $j['approved'], 'approved_at' => $j['approved_at'], 'at' => $j['made_at'], 'narration' => $j['narration'], '_link' => self::source($j),
        ], Db::all("SELECT j.*, (SELECT sum(debit) FROM journal_lines WHERE journal_id=j.id) amount, EXISTS (SELECT 1 FROM journals r WHERE r.reverses_id=j.id) cancelled,
                coalesce(d.reference, p.cheque_no) reference, coalesce(dc.name, pc.name) contact, coalesce(au.name, u.name) approved, coalesce(d.approved_at, j.created_at) approved_at, coalesce(d.created_at, j.created_at) made_at, coalesce(du.name, u.name) maker,
                (SELECT group_concat(a.name, ', ') FROM (SELECT DISTINCT a.name FROM journal_lines l JOIN accounts a ON a.id=l.account_id WHERE l.journal_id=j.id AND a.subtype IN ('cash','bank')) a) bank
            FROM journals j LEFT JOIN users u ON u.id=j.created_by
                LEFT JOIN documents d ON d.id=j.source_id AND d.company_id=j.company_id AND d.type=j.kind LEFT JOIN contacts dc ON dc.id=d.contact_id LEFT JOIN users au ON au.id=d.approved_by LEFT JOIN users du ON du.id=d.created_by
                LEFT JOIN payments p ON p.id=j.source_id AND p.company_id=j.company_id AND p.type=j.kind LEFT JOIN contacts pc ON pc.id=p.contact_id
            WHERE j.company_id=? AND j.date BETWEEN ? AND ? ORDER BY j.date DESC, j.id DESC", $co, $q['from'], $q['to']));

        return [
            'wide' => true, 'note' => 'A cancelled entry and its “Cancellation” are both listed, because both stay in the ledger.',
            'columns' => [$this->date(), $this->pick('kind', 'Type'), $this->text('number', 'Number'), $this->text('reference', 'Reference'), $this->pick('status', 'Status'), $this->pick('contact', 'Party', 2), $this->pick('bank', 'Cash or bank', 2), $this->money('amount', 'Amount'), $this->pick('user', 'Created by', 2), $this->text('approved', 'Approved by'), $this->col('approved_at', 'Approved at', 'time'), $this->col('at', 'Created at', 'time'), $this->text('narration', 'Description')],
            'rows' => $rows, 'totals' => $this->totals($rows, 'amount'),
        ];
    }

    private function journal(int $co, array $q): array
    {
        $entries = [];
        foreach (Db::all('SELECT l.*, j.date, j.number, j.narration, j.kind, j.source_id, EXISTS (SELECT 1 FROM journals r WHERE r.reverses_id=j.id) cancelled, a.name account, a.code, c.name contact FROM journal_lines l JOIN journals j ON j.id=l.journal_id JOIN accounts a ON a.id=l.account_id LEFT JOIN contacts c ON c.id=l.contact_id WHERE l.company_id=? AND j.date BETWEEN ? AND ? ORDER BY j.date DESC, j.id DESC, l.id', $co, $q['from'], $q['to']) as $l) {
            $entries[$l['journal_id']][] = $l;
        }
        $rows = $lines = [];
        foreach ($entries as $id => $list) {
            $l = $list[0];
            $head = ['_g' => $id, 'date' => $l['date'], 'kind' => self::kindName($l['kind']), 'number' => $l['number'], 'status' => $l['cancelled'] ? 'Cancelled' : 'Approved', '_link' => self::source($l)];
            $rows[] = [...$head, 'narration' => $l['narration'], '_kind' => 'entry'];
            foreach ($list as $l) {
                $rows[] = $lines[] = [...$head, 'account' => ($l['contact'] ? "{$l['contact']}, " : '')."{$l['account']} ({$l['code']})", 'narration' => $l['note'], 'debit' => $l['debit'], 'credit' => $l['credit']];
            }
            $rows[] = ['_g' => $id, 'account' => 'Total', ...$this->totals($list, 'debit', 'credit'), '_kind' => 'strong'];
        }
        $more = [$this->date(), $this->pick('kind', 'Type'), $this->text('number', 'Number'), $this->pick('status', 'Status')];
        $columns = [$this->text('account', 'Account'), $this->text('narration', 'Description'), $this->money('debit', 'Debit'), $this->money('credit', 'Credit')];

        return ['entries' => true, 'filterColumns' => $more, 'columns' => $columns, 'csvColumns' => [...$more, ...$columns], 'rows' => $rows, 'totals' => $this->totals($lines, 'debit', 'credit')];
    }

    private function ledgerSummary(int $co, array $q): array
    {
        $rows = array_map(fn ($r) => [...$r, 'open' => $r['open_dr'] - $r['open_cr'], 'close' => $r['close_dr'] - $r['close_cr']], $this->trialRows($co, $q['from'], $q['to']));

        return [
            'groupBy' => 'type', 'note' => 'Balances are debit less credit, so liabilities and income show in brackets.',
            'columns' => [$this->text('account', 'Account'), $this->text('code', 'Code'), $this->pick('type', 'Account type'), $this->pick('sub', 'Group'), $this->money('open', 'Opening'), $this->money('debit', 'Debit'), $this->money('credit', 'Credit'), $this->money('close', 'Closing')],
            'rows' => $rows, 'totals' => $this->totals($rows, 'open', 'debit', 'credit', 'close'),
        ];
    }

    private function ledgerDetail(int $co, array $q): array
    {
        $a = Db::own('accounts', $q['account_id'] ?? $this->ledger->sys($co, 'cash'), $co, 'Account');
        $fy = NepaliDate::fiscalYear($q['from'])['start'];
        $balance = $this->openingOf($co, $a['id'], null, $q['from'], in_array($a['type'], ['income', 'expense'], true) ? $fy : self::BEGIN);
        if ($a['system_key'] === 'retained') {
            $balance -= $this->profit($co, self::BEGIN, NepaliDate::addDays($fy, -1)); // same as the trial balance
        }
        $rows = [['date' => $q['from'], 'particulars' => 'Opening balance', 'balance' => $balance, '_kind' => 'strong']];
        foreach ($this->ledgerLines($co, $q['from'], $q['to'], $a['id']) as $l) {
            $balance += $l['debit'] - $l['credit'];
            $rows[] = ['date' => $l['date'], 'kind' => self::kindName($l['kind']), 'number' => $l['number'], 'particulars' => $l['narration'], 'contact' => $l['contact'], 'debit' => $l['debit'], 'credit' => $l['credit'], 'balance' => $balance, '_link' => self::source($l)];
        }

        return [
            'subtitle' => "{$a['name']} ({$a['code']})", 'running' => true,
            'columns' => [$this->date(), $this->text('kind', 'Type'), $this->text('number', 'Number'), $this->text('particulars', 'Description'), $this->text('contact', 'Party'), $this->money('debit', 'Debit'), $this->money('credit', 'Credit'), $this->money('balance', 'Balance')],
            'rows' => $rows, 'totals' => ['particulars' => 'Closing balance', ...$this->totals($rows, 'debit', 'credit'), 'balance' => $balance],
        ];
    }

    private function ledgerMaster(int $co, array $q): array
    {
        $rows = array_map(fn ($l) => [...$l, 'kind' => self::kindName($l['kind']), '_link' => self::source($l)], Db::all('SELECT l.*, j.date, j.number, j.kind, j.narration, j.source_id, a.code, a.name account, a.type, c.name contact, u.name user FROM journal_lines l JOIN journals j ON j.id=l.journal_id JOIN accounts a ON a.id=l.account_id LEFT JOIN contacts c ON c.id=l.contact_id LEFT JOIN users u ON u.id=j.created_by WHERE l.company_id=? AND j.date BETWEEN ? AND ? ORDER BY a.code, j.date, j.id', $co, $q['from'], $q['to']));

        return [
            'wide' => true, 'groupBy' => 'account',
            'columns' => [$this->date(), $this->pick('account', 'Account'), $this->text('code', 'Code'), $this->pick('kind', 'Type'), $this->text('number', 'Number'), $this->pick('contact', 'Party', 2), $this->text('narration', 'Description'), $this->money('debit', 'Debit'), $this->money('credit', 'Credit'), $this->pick('user', 'Created by', 2)],
            'rows' => $rows, 'totals' => $this->totals($rows, 'debit', 'credit'),
        ];
    }

    private function trialBalance(int $co, array $q): array
    {
        $rows = $this->trialRows($co, $q['from'], $q['to']);
        $t = $this->totals($rows, 'open_dr', 'open_cr', 'debit', 'credit', 'close_dr', 'close_cr');

        return [
            'check' => $t['close_dr'] === $t['close_cr'] && $t['debit'] === $t['credit'], 'groupBy' => 'type',
            'columns' => [$this->text('account', 'Account'), $this->text('code', 'Code'), $this->pick('sub', 'Group', 2), $this->money('open_dr', 'Opening Dr'), $this->money('open_cr', 'Opening Cr'), $this->money('debit', 'Debit'), $this->money('credit', 'Credit'), $this->money('close_dr', 'Closing Dr'), $this->money('close_cr', 'Closing Cr')],
            'rows' => $rows, 'totals' => $t,
        ];
    }

    private function incomeStatement(int $co, array $q): array
    {
        $p = $this->profitAndLoss($co, $q['from'], $q['to'], true);

        return [
            'structured' => true, 'columns' => [$this->text('particulars', 'Particulars'), $this->money('amount', 'This period'), $this->col('share', '% of sales', 'pct'), $this->col('prev', 'Same period last year', 'money', ['shade' => true])],
            'rows' => $p['rows'], 'note' => $p['before'] ? null : 'There is no earlier year to compare with.',
        ];
    }

    private function balanceSheetReport(int $co, array $q): array
    {
        $b = $this->balanceSheet($co, $q['to'], true);

        return [
            'structured' => true, 'asOf' => true, 'check' => $b['assets'] === $b['equity'] + $b['loans'] + $b['cl'] && $b['prevOk'],
            'columns' => [$this->text('particulars', 'Particulars'), $this->money('amount', 'On this date'), $this->col('prev', 'End of last fiscal year', 'money', ['shade' => true])], 'rows' => $b['rows'],
        ];
    }

    /**
     * Adds a heading, its accounts and their total to $rows, and gives back [now, before].
     *
     * @param  list<array>  $list  rows with particulars, amount and prev
     * @return array{0: int, 1: int}
     */
    private function section(array &$rows, string $label, array $list): array
    {
        $list = array_values(array_filter($list, fn ($r) => $r['amount'] || $r['prev']));
        $now = $this->sum($list, 'amount');
        $before = $this->sum($list, 'prev');
        if ($list) {
            array_push($rows, ['particulars' => $label, '_kind' => 'group'], ...$list, ...[['particulars' => 'Total '.lcfirst($label), 'amount' => $now, 'prev' => $before, '_kind' => 'strong']]);
        }

        return [$now, $before];
    }

    /** The same period one BS year earlier sits beside every figure when $compare is on. */
    public function profitAndLoss(int $co, string $from, string $to, bool $compare = false): array
    {
        $pf = $compare ? $this->yearBefore($from) : null;
        $pt = $compare ? $this->yearBefore($to) : null;
        $now = $this->movement($co, $from, $to);
        $old = $pf && $pt ? $this->movement($co, $pf, $pt) : [];
        $accounts = $this->accounts($co);
        $rows = [];
        $part = function (string $label, callable $which, int $sign) use (&$rows, $accounts, $now, $old) {
            return $this->section($rows, $label, array_map(fn ($a) => ['particulars' => $a['name'], 'amount' => $sign * $this->net($now, $a['id']), 'prev' => $sign * $this->net($old, $a['id']), '_link' => "/reports/gl-detail?account_id={$a['id']}"], array_filter($accounts, $which)));
        };
        $total = function (string $label, array $v) use (&$rows) {
            $rows[] = ['particulars' => $label, 'amount' => $v[0], 'prev' => $v[1], '_kind' => 'total'];
        };
        $of = fn (string $subtype) => fn ($a) => $a['subtype'] === $subtype;
        $add = fn ($x, $y) => [$x[0] + $y[0], $x[1] + $y[1]];
        $less = fn ($x, $y) => [$x[0] - $y[0], $x[1] - $y[1]];

        $income = $part('Sales and income', $of('income'), -1);
        $cogs = $part('Cost of sales', $of('cogs'), 1);
        $total('Gross profit', $gross = $less($income, $cogs));
        $other = $part('Other income', $of('other_income'), -1);
        $opex = $part('Operating expenses', fn ($a) => $a['type'] === 'expense' && ! in_array($a['subtype'], ['cogs', 'depreciation', 'finance', 'income_tax'], true), 1);
        $dep = $part('Depreciation', $of('depreciation'), 1);
        $fin = $part('Finance costs', $of('finance'), 1);
        $total('Profit before tax', $before = $less($less($less($add($gross, $other), $opex), $dep), $fin));
        $tax = $part('Income tax expense', $of('income_tax'), 1);
        $total('Net profit', $net = $less($before, $tax));
        foreach ($rows as &$r) {
            if (isset($r['amount'])) {
                $r['share'] = $income[0] ? $r['amount'] / $income[0] * 100 : null;
            }
        }

        return ['rows' => $rows, 'before' => $pf && $pt ? [$pf, $pt] : null, 'income' => $income[0], 'cogs' => $cogs[0], 'gross' => $gross[0], 'other' => $other[0], 'opex' => $opex[0], 'dep' => $dep[0], 'fin' => $fin[0], 'tax' => $tax[0], 'net' => $net[0]];
    }

    public function balanceSheet(int $co, string $to, bool $compare = false): array
    {
        $accounts = $this->accounts($co);
        $fy = NepaliDate::fiscalYear($to);
        $before = NepaliDate::addDays($fy['start'], -1);
        $now = $this->movement($co, self::BEGIN, $to);
        $old = $compare ? $this->movement($co, self::BEGIN, $before) : [];
        $prior = $this->profit($co, self::BEGIN, $before);
        $current = $this->profit($co, $fy['start'], $to);
        $oldPrior = $oldCurrent = 0;
        if ($compare) {
            $last = NepaliDate::fiscalYear($before)['start'];
            $oldPrior = $this->profit($co, self::BEGIN, NepaliDate::addDays($last, -1));
            $oldCurrent = $this->profit($co, $last, $before);
        }
        $rows = [];
        $part = function (string $label, callable $which, int $sign, array $extra = []) use (&$rows, $accounts, $now, $old, $prior, $oldPrior) {
            return $this->section($rows, $label, [...array_map(function ($a) use ($sign, $now, $old, $prior, $oldPrior) {
                $kept = $a['system_key'] === 'retained'; // profit of earlier years

                return ['particulars' => $a['name'], 'amount' => $sign * $this->net($now, $a['id']) + ($kept ? $prior : 0), 'prev' => $sign * $this->net($old, $a['id']) + ($kept ? $oldPrior : 0), '_link' => "/reports/gl-detail?account_id={$a['id']}"];
            }, array_values(array_filter($accounts, $which))), ...$extra]);
        };
        $fixed = $part('Fixed assets', fn ($a) => $a['subtype'] === 'fixed_asset', 1);
        $currentAssets = $part('Current assets', fn ($a) => $a['type'] === 'asset' && $a['subtype'] !== 'fixed_asset', 1);
        $rows[] = ['particulars' => 'Total assets', 'amount' => $fixed[0] + $currentAssets[0], 'prev' => $fixed[1] + $currentAssets[1], '_kind' => 'total'];
        $equity = $part('Equity', fn ($a) => $a['type'] === 'equity', -1, [['particulars' => "Profit this year ({$fy['label']})", 'amount' => $current, 'prev' => $oldCurrent, '_link' => '/reports/income-statement']]);
        $loans = $part('Loans', fn ($a) => $a['subtype'] === 'loan', -1);
        $liabilities = $part('Current liabilities', fn ($a) => $a['type'] === 'liability' && $a['subtype'] !== 'loan', -1);
        $rows[] = ['particulars' => 'Total equity and liabilities', 'amount' => $equity[0] + $loans[0] + $liabilities[0], 'prev' => $equity[1] + $loans[1] + $liabilities[1], '_kind' => 'total'];
        $of = fn (string ...$subtypes) => array_sum(array_map(fn ($a) => in_array($a['subtype'], $subtypes, true) ? $this->net($now, $a['id']) : 0, $accounts));

        return [
            'rows' => $rows, 'before' => $before, 'prevOk' => $fixed[1] + $currentAssets[1] === $equity[1] + $loans[1] + $liabilities[1],
            'fixed' => $fixed[0], 'currentA' => $currentAssets[0], 'assets' => $fixed[0] + $currentAssets[0], 'equity' => $equity[0], 'loans' => $loans[0], 'cl' => $liabilities[0],
            'inventory' => $of('inventory'), 'receivable' => $of('receivable'), 'payable' => -$of('payable'), 'cash' => $of('cash', 'bank'),
        ];
    }

    private function cashFlow(int $co, array $q): array
    {
        $cash = "(SELECT id FROM accounts WHERE company_id=? AND subtype IN ('cash','bank'))";
        $list = Db::all("SELECT a.name, a.type, a.subtype, sum(l.credit-l.debit) amount FROM journal_lines l JOIN journals j ON j.id=l.journal_id JOIN accounts a ON a.id=l.account_id
            WHERE l.company_id=? AND j.date BETWEEN ? AND ? AND a.subtype NOT IN ('cash','bank') AND EXISTS (SELECT 1 FROM journal_lines x WHERE x.journal_id=j.id AND x.account_id IN $cash) GROUP BY a.id HAVING amount<>0 ORDER BY amount DESC", $co, $q['from'], $q['to'], $co);
        $open = Db::one("SELECT coalesce(sum(l.debit-l.credit),0) b FROM journal_lines l JOIN journals j ON j.id=l.journal_id WHERE l.company_id=? AND j.date<? AND l.account_id IN $cash", $co, $q['from'], $co)['b'];
        $rows = [['particulars' => 'Cash and bank at the start', 'amount' => $open, '_kind' => 'total']];
        $net = 0;
        $class = fn ($r) => $r['subtype'] === 'fixed_asset' ? 1 : ($r['type'] === 'equity' || $r['subtype'] === 'loan' ? 2 : 0);
        foreach (['Day-to-day business', 'Buying and selling assets', 'Owners and loans'] as $i => $label) {
            $part = array_values(array_filter($list, fn ($r) => $class($r) === $i));
            $sum = $this->sum($part, 'amount');
            $net += $sum;
            if ($part) {
                array_push($rows, ['particulars' => $label, '_kind' => 'group'], ...array_map(fn ($r) => ['particulars' => $r['name'], 'amount' => $r['amount']], $part), ...[['particulars' => 'Net from '.lcfirst($label), 'amount' => $sum, '_kind' => 'strong']]);
            }
        }
        $rows[] = ['particulars' => 'Cash and bank at the end', 'amount' => $open + $net, '_kind' => 'total'];

        return ['structured' => true, 'note' => 'Money in is plain, money out is in brackets.', 'columns' => [$this->text('particulars', 'Particulars'), $this->money('amount', 'Amount')], 'rows' => $rows];
    }

    // ---------- receivable and payable

    /** Opening and closing balance of every customer or supplier. What happened in between is one click away, in the statement. */
    private function partySummary(int $co, string $key, array $q): array
    {
        $ar = $key === 'ar';
        $s = $ar ? 1 : -1;
        $side = $ar ? 'receivable' : 'payable';
        $page = $ar ? 'customer' : 'supplier';
        $rows = array_map(fn ($r) => [...$r, 'open' => $s * $r['open'], 'close' => $s * $r['close'], '_link' => "/reports/$page-statement?contact_id={$r['id']}"], Db::all('SELECT c.id, c.name, '.self::GROUP.' grp, c.pan, c.phone, sum(CASE WHEN j.date<? THEN l.debit-l.credit ELSE 0 END) open, sum(l.debit-l.credit) close
            FROM journal_lines l JOIN journals j ON j.id=l.journal_id JOIN contacts c ON c.id=l.contact_id WHERE l.company_id=? AND l.account_id=? AND j.date<=? GROUP BY c.id ORDER BY c.name', $q['from'], $co, $this->ledger->sys($co, $key), $q['to']));

        return [
            'zero' => 'close', 'note' => 'An amount in brackets is an advance '.($ar ? 'received from the customer' : 'paid to the supplier').'.',
            'columns' => [$this->text('name', $ar ? 'Customer' : 'Supplier'), $this->pick('grp', 'Contact group'), $this->text('pan', 'PAN'), $this->text('phone', 'Phone'), $this->money('open', "Opening $side"), $this->money('close', "Closing $side")],
            'rows' => $rows, 'totals' => $this->totals($rows, 'open', 'close'),
        ];
    }

    private function statement(int $co, string $key, array $q): array
    {
        $account = $this->ledger->sys($co, $key);
        $sign = $key === 'ap' ? -1 : 1;
        $c = Db::own('contacts', $q['contact_id'], $co, 'Party');
        $balance = $sign * $this->openingOf($co, $account, $c['id'], $q['from']);
        $rows = [['date' => $q['from'], 'particulars' => 'Opening balance', 'balance' => $balance, '_kind' => 'strong']];
        foreach ($this->ledgerLines($co, $q['from'], $q['to'], $account, $c['id']) as $l) {
            $balance += $sign * ($l['debit'] - $l['credit']);
            $rows[] = ['date' => $l['date'], 'kind' => self::kindName($l['kind']), 'number' => $l['number'], 'particulars' => $l['narration'], 'debit' => $l['debit'], 'credit' => $l['credit'], 'balance' => $balance, '_link' => self::source($l)];
        }

        return [
            'subtitle' => implode(', ', array_filter([$c['name'], $c['pan'] ? "PAN {$c['pan']}" : null, $c['phone'], $c['address']])), 'running' => true,
            'columns' => [$this->date(), $this->text('kind', 'Type'), $this->text('number', 'Number'), $this->text('particulars', 'Description'), $this->money('debit', 'Debit'), $this->money('credit', 'Credit'), $this->money('balance', $key === 'ar' ? 'Receivable' : 'Payable')],
            'rows' => $rows, 'totals' => ['particulars' => 'Closing balance', ...$this->totals($rows, 'debit', 'credit'), 'balance' => $balance],
        ];
    }

    private function ageing(int $co, string $key, array $q): array
    {
        $s = $key === 'ap' ? -1 : 1;
        $page = $key === 'ar' ? 'customer' : 'supplier';
        $ages = array_keys(self::AGES);
        $rows = [];
        foreach (Db::all('SELECT c.id, c.name, '.self::GROUP.' grp, c.credit_days, sum(l.debit-l.credit) bal FROM journal_lines l JOIN journals j ON j.id=l.journal_id JOIN contacts c ON c.id=l.contact_id WHERE l.company_id=? AND l.account_id=? AND j.date<=? GROUP BY c.id ORDER BY c.name', $co, $this->ledger->sys($co, $key), $q['to']) as $r) {
            $rows[$r['id']] = ['id' => $r['id'], 'name' => $r['name'], 'grp' => $r['grp'], 'term' => $r['credit_days'] ? "{$r['credit_days']} days" : 'Cash', ...array_fill_keys($ages, 0), 'total' => $s * $r['bal'], '_link' => "/reports/$page-statement?contact_id={$r['id']}"];
        }
        foreach ($this->openDocs($co, $key === 'ar' ? "'invoice'" : "'bill','expense'", $q['to']) as $d) {
            if (isset($rows[$d['contact_id']])) {
                $since = ($q['by'] ?? '') === 'bill' ? $d['date'] : ($d['due_date'] ?: $d['date']);
                $rows[$d['contact_id']][$this->bucket(NepaliDate::diffDays($q['to'], $since))] += $d['due'];
            }
        }
        $rows = array_values(array_filter(array_map(fn ($r) => [...$r, 'other' => $r['total'] - array_sum(array_map(fn ($a) => $r[$a], $ages))], $rows), fn ($r) => $r['total'] || $r['other']));

        return [
            'note' => '“Not matched” holds advances, opening balances and payments not yet matched to a bill.', 'zero' => 'total', 'methods' => true,
            'columns' => [$this->pick('name', $key === 'ar' ? 'Customer' : 'Supplier', 2), $this->pick('grp', 'Contact group'), $this->pick('term', 'Credit term', 2), ...array_map($this->money(...), $ages, array_values(self::AGES)), $this->money('other', 'Not matched'), $this->money('total', 'Total')],
            'rows' => $rows, 'totals' => $this->totals($rows, ...$ages, ...['other', 'total']),
        ];
    }

    private function billAge(int $co, string $types, array $q): array
    {
        $rows = array_map(function ($d) use ($q) {
            $days = max(0, NepaliDate::diffDays($q['to'], $d['due_date'] ?: $d['date']));

            return [...$d, 'days' => $days, 'age' => self::AGES[$this->bucket($days)], 'paid' => $d['payable'] - $d['due'], '_link' => "/paper/{$d['id']}"];
        }, $this->openDocs($co, $types, $q['to']));

        return [
            'columns' => [$this->date(), $this->text('number', 'Number'), $this->text('reference', 'Reference'), $this->pick('contact', 'Party'), $this->pick('grp', 'Contact group', 2), $this->text('phone', 'Phone'), $this->date('due_date', 'Due'), $this->col('days', 'Days late', 'num'), $this->pick('age', 'Age'), $this->money('payable', 'Billed'), $this->money('paid', 'Paid or returned'), $this->money('due', 'Left to pay')],
            'rows' => $rows, 'totals' => $this->totals($rows, 'payable', 'paid', 'due'),
        ];
    }

    private function matching(int $co, string $type, array $q): array
    {
        $rows = array_map(fn ($r) => [...$r, 'method' => self::METHODS[$r['method']] ?? $r['method'], '_link' => "/payment/{$r['id']}"], Db::all('SELECT p.id, p.date, p.number, c.name contact, d.number bill, a.amount, p.amount+p.tds paid, p.method, d.date bill_date FROM allocations a JOIN payments p ON p.id=a.payment_id JOIN documents d ON d.id=a.document_id JOIN contacts c ON c.id=p.contact_id
            WHERE a.company_id=? AND p.type=? AND p.date BETWEEN ? AND ? ORDER BY p.date, p.id', $co, $type, $q['from'], $q['to']));

        return [
            'columns' => [$this->date(), $this->text('number', 'Payment'), $this->pick('contact', 'Party'), $this->pick('method', 'Method'), $this->text('bill', 'Matched to'), $this->date('bill_date', 'Bill date'), $this->money('paid', 'Payment total'), $this->money('amount', 'Matched')],
            'rows' => $rows, 'totals' => $this->totals($rows, 'amount'),
        ];
    }

    // ---------- sales and purchase

    /** Every line of the bills between two dates. Returns count as minus. */
    private function docLines(int $co, string $side, string $from, string $to): array
    {
        [$types, $return] = self::SIDES[$side];

        return array_map(function ($l) {
            // price before any discount, always without VAT, so that amount less discount is exactly the net
            $gross = $l['net'];
            if ($l['disc_bp'] || $l['doc_discount']) {
                $gross = Calc::mulDiv($l['qty'], $l['rate'], 1000);
                if ($l['inclusive']) {
                    $gross = Calc::mulDiv($gross, 10000, 10000 + Calc::vat($l['tax']));
                }
            }
            $s = $l['s'];

            return [...$l, 'qty' => $s * $l['qty'], 'gross' => $s * $gross, 'disc' => $s * ($gross - $l['net']), 'net' => $s * $l['net'], 'vat' => $s * $l['vat'], 'cost' => $s * $l['cost'], 'total' => $s * ($l['net'] + $l['vat'])];
        }, Db::all('SELECT d.id, d.type, d.date, d.number, d.reference, d.contact_id, c.name contact, c.pan, '.self::GROUP." grp, l.product_id, coalesce(p.name, l.description) item, p.sku, p.track_stock, (SELECT name FROM categories k WHERE k.id=p.category_id) category, l.unit, l.rate, l.tax, l.disc_bp,
                coalesce(r.inclusive, d.inclusive) inclusive, coalesce(r.discount, d.discount) doc_discount, CASE WHEN d.type='$return' THEN -1 ELSE 1 END s, l.qty, l.net, l.vat, l.cost
            FROM doc_lines l JOIN documents d ON d.id=l.document_id JOIN contacts c ON c.id=d.contact_id LEFT JOIN products p ON p.id=l.product_id LEFT JOIN documents r ON r.id=d.ref_doc_id
            WHERE d.company_id=? AND d.type IN ($types) AND d.status='approved' AND d.date BETWEEN ? AND ? ORDER BY d.date, d.id, l.id", $co, $from, $to));
    }

    private function amounts(string $side): array
    {
        return [$this->money('gross', 'Amount'), $this->money('disc', 'Discount'), $this->money('net', self::SIDES[$side][3]), $this->money('vat', 'VAT amount'), $this->money('total', 'Total amount')];
    }

    /** What a line is grouped by: the item, or the customer or supplier. */
    private function who(string $side, array $l, bool $item): array
    {
        if ($item) {
            return ['name' => $l['item'], 'sku' => $l['sku'], 'category' => $l['category'], 'unit' => $l['unit'], ...($l['product_id'] && $l['track_stock'] ? ['_link' => "/reports/inventory-ledger?product_id={$l['product_id']}"] : [])];
        }

        return ['name' => $l['contact'], 'pan' => $l['pan'], 'grp' => $l['grp'], '_link' => '/reports/'.($side === 'sales' ? 'customer' : 'supplier')."-statement?contact_id={$l['contact_id']}"];
    }

    private function key(array $l, bool $item): string|int
    {
        return $item ? $l['product_id'] ?? "~{$l['item']}" : $l['contact_id'];
    }

    private function grouped(int $co, string $side, array $q, bool $item): array
    {
        $rows = $bills = [];
        foreach ($this->docLines($co, $side, $q['from'], $q['to']) as $l) {
            $k = $this->key($l, $item);
            $rows[$k] ??= $this->who($side, $l, $item) + ['qty' => 0] + array_fill_keys(self::SUMS, 0);
            $bills[$k][$l['id']] = true;
            foreach (['qty', ...self::SUMS] as $f) {
                $rows[$k][$f] += $l[$f];
            }
        }
        foreach ($rows as $k => &$r) {
            $r += ['bills' => count($bills[$k]), 'avg' => $r['qty'] ? $this->round($r['net'] * 1000 / $r['qty']) : 0];
        }
        unset($r);
        usort($rows, fn ($a, $b) => $b['net'] <=> $a['net']);

        return [
            'columns' => $item
                ? [$this->pick('name', 'Item', 2), $this->text('sku', 'Code'), $this->pick('category', 'Category'), $this->qty('qty', 'Quantity'), $this->text('unit', 'Unit'), $this->money('avg', 'Average rate'), ...$this->amounts($side)]
                : [$this->pick('name', self::SIDES[$side][2], 2), $this->text('pan', 'PAN'), $this->pick('grp', 'Contact group'), $this->col('bills', 'Bills', 'num'), ...$this->amounts($side)],
            'rows' => $rows, 'totals' => $this->totals($rows, ...($item ? [] : ['bills']), ...self::SUMS),
        ];
    }

    private function monthly(int $co, string $side, array $q, bool $item): array
    {
        $fy = NepaliDate::fiscalYear($q['to']);
        $months = NepaliDate::fiscalMonths($fy['startYear']);
        $columns = $quarter = [];
        foreach ($months as $i => $m) {
            $columns[] = $this->money($m['key'], "{$m['label']} ".substr($m['key'], 0, 4));
            $quarter[$m['key']] = 'q'.(intdiv($i, 3) + 1);
            if ($i % 3 === 2) {
                $columns[] = $this->col($quarter[$m['key']], ['1st', '2nd', '3rd', '4th'][intdiv($i, 3)].' quarter', 'money', ['shade' => true]);
            }
        }
        $keys = array_column($columns, 'key');
        $rows = [];
        foreach ($this->docLines($co, $side, $fy['start'], $fy['end']) as $l) {
            $k = $this->key($l, $item);
            $rows[$k] ??= $this->who($side, $l, $item) + array_fill_keys($keys, 0) + ['total' => 0];
            $month = substr(NepaliDate::toBs($l['date']), 0, 7);
            foreach ([$month, $quarter[$month], 'total'] as $f) {
                $rows[$k][$f] += $l['net'];
            }
        }
        usort($rows, fn ($a, $b) => $b['total'] <=> $a['total']);
        $first = $item ? [$this->text('sku', 'Code'), $this->pick('category', 'Category')] : [$this->text('pan', 'PAN'), $this->pick('grp', 'Contact group')];

        return [
            'subtitle' => "Fiscal year {$fy['label']}, before VAT", 'fiscal' => $fy['startYear'], 'wide' => true,
            'columns' => [$this->text('name', $item ? 'Item' : self::SIDES[$side][2]), ...$first, ...$columns, $this->col('total', 'Year total', 'money', ['shade' => true])],
            'rows' => $rows, 'totals' => $this->totals($rows, ...$keys, ...['total']),
        ];
    }

    private function master(int $co, string $side, array $q): array
    {
        $rows = array_map(fn ($l) => [...$l, 'kind' => self::kindName($l['type']), '_link' => "/paper/{$l['id']}"], $this->docLines($co, $side, $q['from'], $q['to']));

        return [
            'wide' => true, 'columns' => [$this->date(), $this->pick('kind', 'Type'), $this->text('number', 'Number'), $this->pick('contact', self::SIDES[$side][2]), $this->pick('grp', 'Contact group', 2), $this->pick('item', 'Item', 2), $this->pick('category', 'Category', 2), $this->qty('qty', 'Quantity'), $this->text('unit', 'Unit'), $this->money('rate', 'Rate'), ...$this->amounts($side)],
            'rows' => $rows, 'totals' => $this->totals($rows, ...self::SUMS),
        ];
    }

    private function salesByDay(int $co, array $q): array
    {
        $rows = $bills = [];
        foreach ($this->docLines($co, 'sales', $q['from'], $q['to']) as $l) {
            $rows[$l['date']] ??= ['date' => $l['date'], ...array_fill_keys([...self::SUMS, 'cost'], 0)];
            $bills[$l['date']][$l['id']] = true;
            foreach ([...self::SUMS, 'cost'] as $f) {
                $rows[$l['date']][$f] += $l[$f];
            }
        }
        $rows = array_values(array_map(fn ($r) => [...$r, 'bills' => count($bills[$r['date']]), 'profit' => $r['net'] - $r['cost']], $rows));

        return ['columns' => [$this->date(), $this->col('bills', 'Bills', 'num'), ...$this->amounts('sales'), $this->money('cost', 'Cost of goods'), $this->money('profit', 'Gross profit')], 'rows' => $rows, 'totals' => $this->totals($rows, 'bills', ...[...self::SUMS, 'cost', 'profit'])];
    }

    private function profitability(int $co, array $q): array
    {
        $rows = [];
        foreach ($this->docLines($co, 'sales', $q['from'], $q['to']) as $l) {
            $k = $this->key($l, true);
            $rows[$k] ??= $this->who('sales', $l, true) + ['qty' => 0, 'net' => 0, 'cost' => 0];
            foreach (['qty', 'net', 'cost'] as $f) {
                $rows[$k][$f] += $l[$f];
            }
        }
        $rows = array_map(fn ($r) => [...$r, 'profit' => $r['net'] - $r['cost'], 'margin' => $r['net'] ? ($r['net'] - $r['cost']) / $r['net'] * 100 : 0], $rows);
        usort($rows, fn ($a, $b) => $b['profit'] <=> $a['profit']);

        return [
            'columns' => [$this->pick('name', 'Item', 2), $this->text('sku', 'Code'), $this->pick('category', 'Category'), $this->qty('qty', 'Sold'), $this->text('unit', 'Unit'), $this->money('net', 'Net sales'), $this->money('cost', 'Cost'), $this->money('profit', 'Gross profit'), $this->col('margin', 'Margin', 'pct')],
            'rows' => $rows, 'totals' => $this->totals($rows, 'net', 'cost', 'profit'),
        ];
    }

    // ---------- tax

    private function registerDocs(int $co, string $types, array $q): array
    {
        return Db::all("SELECT d.*, c.name contact, c.pan, (SELECT sum(l.net) FROM doc_lines l JOIN accounts a ON a.id=l.account_id WHERE l.document_id=d.id AND a.subtype='fixed_asset' AND l.tax IN ('V13','V5')) cap_net,
                (SELECT sum(l.vat) FROM doc_lines l JOIN accounts a ON a.id=l.account_id WHERE l.document_id=d.id AND a.subtype='fixed_asset') cap_vat, r.number ref_number
            FROM documents d JOIN contacts c ON c.id=d.contact_id LEFT JOIN documents r ON r.id=d.ref_doc_id WHERE d.company_id=? AND d.type IN ($types) AND d.status='approved' AND d.date BETWEEN ? AND ? ORDER BY d.date, d.id", $co, $q['from'], $q['to']);
    }

    /** Columns for the customs papers, only when a bill in this period has them. */
    private function customs(array $docs, string $flag, string $country, array $columns): array
    {
        return array_filter($docs, fn ($d) => $d[$flag]) ? [$this->pick('country', $country), ...$columns] : [];
    }

    private function salesRegister(int $co, string $type, array $q): array
    {
        $docs = $this->registerDocs($co, "'$type'", $q);
        $customs = $this->customs($docs, 'is_export', 'Export country', $type === 'invoice' ? [$this->text('customs', 'Export document no.'), $this->date('cdate', 'Export document date')] : []);
        $rows = array_map(fn ($d) => ['id' => $d['id'], 'date' => $d['date'], 'number' => $d['number'], 'ref' => $d['ref_number'], 'contact' => $d['contact'], 'pan' => $d['pan'], 'total' => $d['net'], 'exempt' => $d['exempt'], 'zero' => $d['zero'], 'taxable' => $d['taxable'], 'vat' => $d['vat'], 'country' => $d['trade_country'], 'customs' => $d['customs_no'], 'cdate' => $d['customs_date'], '_link' => "/paper/{$d['id']}"], $docs);

        return [
            'wide' => true, 'columns' => [$this->date(), $this->text('number', 'Bill no.'), ...($type === 'credit_note' ? [$this->text('ref', 'Against invoice')] : []), $this->pick('contact', 'Buyer'), $this->text('pan', 'Buyer PAN'), $this->money('total', 'Total before VAT'), $this->money('exempt', 'Exempt'), $this->money('zero', 'Zero rated export'), $this->money('taxable', 'Taxable'), $this->money('vat', 'VAT'), ...$customs],
            'rows' => $rows, 'totals' => $this->totals($rows, 'total', 'exempt', 'zero', 'taxable', 'vat'),
        ];
    }

    private function purchaseRegister(int $co, string $types, array $q, bool $returns): array
    {
        $docs = $this->registerDocs($co, $types, $q);
        $customs = $this->customs($docs, 'is_import', 'Import country', $returns ? [] : [$this->date('cdate', 'Customs date')]);
        $rows = array_map(function ($d) {
            $cn = $d['cap_net'] ?? 0;
            $cv = $d['cap_vat'] ?? 0;
            $import = $d['is_import'];
            $taxable = $d['taxable'] - $cn;
            $vat = $d['vat'] - $cv;

            return ['id' => $d['id'], 'date' => $d['date'], 'number' => $d['reference'] ?: $d['number'], 'own' => $d['number'], 'ref' => $d['ref_number'], 'customs' => $d['customs_no'], 'country' => $d['trade_country'], 'cdate' => $d['customs_date'], 'contact' => $d['contact'], 'pan' => $d['pan'], 'total' => $d['net'], 'exempt' => $d['exempt'] + $d['zero'], 'taxable' => $import ? 0 : $taxable, 'vat' => $import ? 0 : $vat, 'itax' => $import ? $taxable : 0, 'ivat' => $import ? $vat : 0, 'cn' => $cn, 'cv' => $cv, '_link' => "/paper/{$d['id']}"];
        }, $docs);

        return [
            'wide' => true, 'columns' => [$this->date(), $this->text('number', 'Supplier bill no.'), $this->text('own', 'Our no.'), $returns ? $this->text('ref', 'Against bill') : $this->text('customs', 'Customs no.'), $this->pick('contact', 'Supplier'), $this->text('pan', 'Supplier PAN'), $this->money('total', 'Total before VAT'), $this->money('exempt', 'Exempt'), $this->money('taxable', 'Taxable local'), $this->money('vat', 'VAT local'), $this->money('itax', 'Taxable import'), $this->money('ivat', 'VAT import'), $this->money('cn', 'Capital goods'), $this->money('cv', 'VAT capital'), ...$customs],
            'rows' => $rows, 'totals' => $this->totals($rows, 'total', 'exempt', 'taxable', 'vat', 'itax', 'ivat', 'cn', 'cv'),
        ];
    }

    private function vatSummary(int $co, array $q): array
    {
        $v = $this->vatFigures($co, $q['from'], $q['to']);
        $row = fn ($label, $x, $k = 1) => ['particulars' => $label, 'taxable' => $k * $x['taxable'], 'exempt' => $k * ($x['exempt'] + $x['zero']), 'vat' => $k * $x['vat']];

        return ['structured' => true, 'note' => 'Add any credit carried forward from earlier months before you file.', 'columns' => [$this->text('particulars', 'Particulars'), $this->money('taxable', 'Taxable'), $this->money('exempt', 'Exempt and zero rated'), $this->money('vat', 'VAT')], 'rows' => [
            $row('Sales', $v['s']), $row('Less sales returns', $v['sr'], -1), ['particulars' => 'VAT collected', 'vat' => $v['output'], '_kind' => 'strong'],
            $row('Purchases and expenses', $v['p']), $row('Less purchase returns', $v['pr'], -1), ['particulars' => 'VAT paid on purchases', 'vat' => $v['input'], '_kind' => 'strong'],
            ['particulars' => $v['net'] >= 0 ? 'VAT to pay for this period' : 'VAT credit to carry forward', 'vat' => abs($v['net']), '_kind' => 'total'],
        ]];
    }

    private function tds(int $co, array $q): array
    {
        $rows = [
            ...array_map(function ($r) {
                $s = $r['type'] === 'debit_note' ? -1 : 1;

                return [...$r, 'base' => $s * $r['base'], 'tds' => $s * $r['tds'], 'rate' => $r['tds_bp'] / 100 .'%', '_link' => "/paper/{$r['id']}"];
            }, Db::all("SELECT d.id, d.date, d.number, d.type, d.net base, d.tds_bp, d.tds, c.name contact, c.pan FROM documents d JOIN contacts c ON c.id=d.contact_id WHERE d.company_id=? AND d.status='approved' AND d.tds>0 AND d.date BETWEEN ? AND ?", $co, $q['from'], $q['to'])),
            ...array_map(fn ($r) => [...$r, 'rate' => 'On payment', '_link' => "/payment/{$r['id']}"], Db::all("SELECT p.id, p.date, p.number, p.amount+p.tds base, p.tds, c.name contact, c.pan FROM payments p JOIN contacts c ON c.id=p.contact_id WHERE p.company_id=? AND p.type='payment' AND p.status='approved' AND p.tds>0 AND p.date BETWEEN ? AND ?", $co, $q['from'], $q['to'])),
            ...array_map(fn ($r) => [...$r, 'rate' => 'Salary', '_link' => "/payroll/{$r['id']}"], Db::all("SELECT r.id, r.date, r.number, s.gross base, s.tax tds, e.name contact, e.pan FROM payslips s JOIN payruns r ON r.id=s.payrun_id JOIN employees e ON e.id=s.employee_id WHERE s.company_id=? AND r.status='approved' AND s.tax>0 AND r.date BETWEEN ? AND ?", $co, $q['from'], $q['to'])),
        ];
        usort($rows, fn ($a, $b) => $a['date'] <=> $b['date']);

        return ['columns' => [$this->date(), $this->text('number', 'Number'), $this->pick('contact', 'Party'), $this->text('pan', 'PAN'), $this->money('base', 'Amount'), $this->pick('rate', 'Rate'), $this->money('tds', 'TDS deducted')], 'rows' => $rows, 'totals' => $this->totals($rows, 'base', 'tds')];
    }

    private function annex13(int $co, array $q): array
    {
        $fy = NepaliDate::fiscalYear($q['to']);
        $rows = [];
        foreach (Db::all("SELECT d.type, d.taxable, d.exempt+d.zero ex, c.id cid, c.name, c.pan FROM documents d JOIN contacts c ON c.id=d.contact_id WHERE d.company_id=? AND d.status='approved' AND d.type IN ('invoice','credit_note','bill','expense','debit_note') AND d.date BETWEEN ? AND ?", $co, $fy['start'], $fy['end']) as $d) {
            $buy = ! in_array($d['type'], ['invoice', 'credit_note'], true);
            $s = in_array($d['type'], ['credit_note', 'debit_note'], true) ? -1 : 1;
            $k = ($buy ? 'P' : 'S').($d['pan'] ?: "c{$d['cid']}");
            $rows[$k] ??= ['pan' => $d['pan'], 'name' => $d['name'], 'side' => $buy ? 'Purchase' : 'Sales', 'exempt' => 0, 'taxable' => 0];
            $rows[$k]['exempt'] += $s * $d['ex'];
            $rows[$k]['taxable'] += $s * $d['taxable'];
        }
        $rows = array_values(array_filter($rows, fn ($r) => $r['exempt'] + $r['taxable'] > 10_000_000));
        usort($rows, fn ($a, $b) => $a['side'] <=> $b['side'] ?: $b['taxable'] <=> $a['taxable']);

        return ['subtitle' => "Fiscal year {$fy['label']}: parties above Rs 1,00,000", 'fiscal' => $fy['startYear'], 'columns' => [$this->text('name', 'Taxpayer'), $this->text('pan', 'PAN'), $this->pick('side', 'Sales or purchase'), $this->money('exempt', 'Exempt amount'), $this->money('taxable', 'Taxable amount')], 'rows' => $rows, 'totals' => $this->totals($rows, 'exempt', 'taxable')];
    }

    private function annex5(int $co, array $q): array
    {
        $rows = array_map(fn ($d) => [
            'fy' => NepaliDate::fiscalYear($d['date'])['label'], 'number' => $d['number'], 'contact' => $d['contact'], 'pan' => $d['pan'], 'date' => $d['date'], 'amount' => $d['subtotal'], 'discount' => $d['discount'], 'taxable' => $d['taxable'], 'vat' => $d['vat'], 'total' => $d['total'], 'sync' => 'No',
            'printed' => $d['print_count'] ? 'Yes' : 'No', 'active' => $d['status'] === 'void' ? 'No' : 'Yes', 'printed_at' => $d['printed_at'] ? gmdate('Y-m-d H:i', intdiv($d['printed_at'], 1000) + 345 * 60) : '', 'entered' => $d['entered_by'], 'printed_by' => $d['printed_by_name'], 'method' => $d['method'] ?: 'credit', '_link' => "/paper/{$d['id']}",
        ], Db::all("SELECT d.*, c.name contact, c.pan, u.name entered_by, pu.name printed_by_name, (SELECT group_concat(DISTINCT p.method) FROM allocations a JOIN payments p ON p.id=a.payment_id WHERE a.document_id=d.id) method FROM documents d JOIN contacts c ON c.id=d.contact_id LEFT JOIN users u ON u.id=d.created_by LEFT JOIN users pu ON pu.id=d.printed_by
            WHERE d.company_id=? AND d.type IN ('invoice','credit_note') AND d.status<>'draft' AND d.date BETWEEN ? AND ? ORDER BY d.id", $co, $q['from'], $q['to']));

        return ['wide' => true, 'note' => 'Bills are not sent to the IRD central system from this app, so the sync column always says No.', 'columns' => [$this->text('fy', 'Fiscal year'), $this->text('number', 'Bill no.'), $this->pick('contact', 'Customer'), $this->text('pan', 'Customer PAN'), $this->date('date', 'Bill date'), $this->money('amount', 'Amount'), $this->money('discount', 'Discount'), $this->money('taxable', 'Taxable'), $this->money('vat', 'Tax'), $this->money('total', 'Total'), $this->text('sync', 'Synced with IRD'), $this->text('printed', 'Printed'), $this->pick('active', 'Active'), $this->text('printed_at', 'Printed time'), $this->text('entered', 'Entered by'), $this->text('printed_by', 'Printed by'), $this->text('method', 'Payment')], 'rows' => $rows];
    }

    // ---------- inventory

    private function stockPosition(int $co, array $q): array
    {
        $rows = array_map(fn ($p) => [...$p, 'avg' => $p['qty'] ? Calc::mulDiv($p['value'], 1000, $p['qty']) : 0, 'state' => $p['reorder_level'] && $p['qty'] <= $p['reorder_level'] ? 'Low' : '', '_link' => "/reports/inventory-ledger?product_id={$p['id']}"], $this->stock->at($co, $q['to'], $q['warehouse_id'] ?? null));

        return ['asOf' => true, 'zero' => 'qty', 'columns' => [$this->pick('name', 'Item'), $this->text('sku', 'Code'), $this->pick('category', 'Category'), $this->qty('qty', 'Quantity'), $this->text('unit', 'Unit'), $this->money('avg', 'Rate'), $this->money('value', 'Amount'), $this->pick('state', 'Alert', 2)], 'rows' => $rows, 'totals' => $this->totals($rows, 'value')];
    }

    private function stockAgeing(int $co, array $q): array
    {
        $rows = array_map(function ($p) use ($co, $q) {
            $r = ['sku' => $p['sku'], 'name' => $p['name'], 'category' => $p['category'], 'unit' => $p['unit'], '_link' => "/reports/inventory-ledger?product_id={$p['id']}", 'qty' => $p['qty'], 'b0' => 0, 'b30' => 0, 'b60' => 0, 'b90' => 0, 'value' => $p['value']];
            $left = $p['qty'];
            foreach (Db::all("SELECT date, sum(qty) qty FROM stock_moves WHERE company_id=? AND product_id=? AND date<=? AND qty>0 AND kind NOT IN ('transfer','reversal') GROUP BY date ORDER BY date DESC", $co, $p['id'], $q['to']) as $m) {
                $n = min($left, $m['qty']);
                $r[$this->bucket(max(1, NepaliDate::diffDays($q['to'], $m['date'])))] += $n;
                $left -= $n;
                if (! $left) {
                    break;
                }
            }
            $r['b90'] += $left;

            return $r;
        }, array_values(array_filter($this->stock->at($co, $q['to']), fn ($p) => $p['qty'] > 0)));

        return ['asOf' => true, 'note' => 'Assumes the oldest goods leave first.', 'columns' => [$this->pick('name', 'Item', 2), $this->text('sku', 'Code'), $this->pick('category', 'Category'), $this->qty('b0', '0–30 days'), $this->qty('b30', '31–60 days'), $this->qty('b60', '61–90 days'), $this->qty('b90', '91+ days'), $this->qty('qty', 'In stock'), $this->text('unit', 'Unit'), $this->money('value', 'Value')], 'rows' => $rows, 'totals' => $this->totals($rows, 'value')];
    }

    private function stockMovement(int $co, array $q): array
    {
        $rows = array_map(fn ($r) => [...$r, '_link' => "/reports/inventory-ledger?product_id={$r['id']}"], Db::all("SELECT p.id, p.sku, p.name, (SELECT name FROM categories k WHERE k.id=p.category_id) category, (SELECT symbol FROM units u WHERE u.id=p.unit_id) unit, sum(CASE WHEN m.date<? THEN m.qty ELSE 0 END) oq, sum(CASE WHEN m.date>=? AND m.qty>0 THEN m.qty ELSE 0 END) iq, sum(CASE WHEN m.date>=? AND m.qty<0 THEN -m.qty ELSE 0 END) xq, sum(m.qty) cq, sum(m.value) cv
            FROM stock_moves m JOIN products p ON p.id=m.product_id WHERE m.company_id=? AND m.date<=? AND m.kind<>'transfer' GROUP BY p.id ORDER BY p.name", $q['from'], $q['from'], $q['from'], $co, $q['to']));

        return ['columns' => [$this->pick('name', 'Item', 2), $this->text('sku', 'Code'), $this->pick('category', 'Category'), $this->text('unit', 'Unit'), $this->qty('oq', 'Opening'), $this->qty('iq', 'In'), $this->qty('xq', 'Out'), $this->qty('cq', 'Closing'), $this->money('cv', 'Closing value')], 'rows' => $rows, 'totals' => $this->totals($rows, 'cv')];
    }

    private function stockLedger(int $co, array $q): array
    {
        $p = Db::own('products', $q['product_id'], $co, 'Product');
        ['q' => $qty, 'v' => $value] = Db::one('SELECT coalesce(sum(qty),0) q, coalesce(sum(value),0) v FROM stock_moves WHERE company_id=? AND product_id=? AND date<?', $co, $p['id'], $q['from']);
        $rows = [['date' => $q['from'], 'kind' => 'Opening', 'bal' => $qty, 'value' => $value, '_kind' => 'strong']];
        foreach (Db::all('SELECT m.*, w.name wh FROM stock_moves m JOIN warehouses w ON w.id=m.warehouse_id WHERE m.company_id=? AND m.product_id=? AND m.date BETWEEN ? AND ? ORDER BY m.date, m.id', $co, $p['id'], $q['from'], $q['to']) as $m) {
            $qty += $m['qty'];
            $value += $m['value'];
            $rows[] = ['date' => $m['date'], 'number' => $m['number'], 'kind' => $this->moveName($m['kind']), 'wh' => $m['wh'], 'in' => max($m['qty'], 0), 'out' => max(-$m['qty'], 0), 'cost' => $m['value'], 'bal' => $qty, 'value' => $value];
        }

        return ['subtitle' => "{$p['name']} ({$p['sku']})", 'running' => true, 'columns' => [$this->date(), $this->text('number', 'Number'), $this->text('kind', 'Type'), $this->text('wh', 'Warehouse'), $this->qty('in', 'In'), $this->qty('out', 'Out'), $this->money('cost', 'Value'), $this->qty('bal', 'Balance'), $this->money('value', 'Balance value')], 'rows' => $rows];
    }

    private function stockMaster(int $co, array $q): array
    {
        $rows = array_map(fn ($m) => [...$m, 'kind' => $this->moveName($m['kind'])], Db::all('SELECT m.*, p.sku, p.name, (SELECT name FROM categories k WHERE k.id=p.category_id) category, w.name wh FROM stock_moves m JOIN products p ON p.id=m.product_id JOIN warehouses w ON w.id=m.warehouse_id WHERE m.company_id=? AND m.date BETWEEN ? AND ? ORDER BY m.date, m.id', $co, $q['from'], $q['to']));

        return ['wide' => true, 'columns' => [$this->date(), $this->pick('kind', 'Type'), $this->text('number', 'Number'), $this->pick('name', 'Item'), $this->text('sku', 'Code'), $this->pick('category', 'Category', 2), $this->pick('wh', 'Warehouse', 2), $this->qty('qty', 'Quantity'), $this->money('value', 'Value'), $this->text('note', 'Note')], 'rows' => $rows, 'totals' => $this->totals($rows, 'value')];
    }

    // ---------- analytics and system

    private function tradingAssets(int $co, array $q): array
    {
        $fy = NepaliDate::fiscalYear($q['to']);
        $rows = array_map(function ($m) use ($co) {
            $b = $this->balanceSheet($co, $m['end']);

            return ['month' => $m['label'], 'receivable' => $b['receivable'], 'inventory' => $b['inventory'], 'payable' => $b['payable'], 'net' => $b['receivable'] + $b['inventory'] - $b['payable']];
        }, array_values(array_filter(NepaliDate::fiscalMonths($fy['startYear']), fn ($m) => $m['start'] <= NepaliDate::today())));

        return ['subtitle' => "Fiscal year {$fy['label']}, month-end", 'fiscal' => $fy['startYear'], 'structured' => true, 'columns' => [$this->text('month', 'Month'), $this->money('receivable', 'Accounts receivable'), $this->money('inventory', 'Stock'), $this->money('payable', 'Accounts payable'), $this->money('net', 'Net trading assets')], 'rows' => $rows];
    }

    private function ratios(int $co, array $q): array
    {
        $p = $this->profitAndLoss($co, $q['from'], $q['to']);
        $b = $this->balanceSheet($co, $q['to']);
        $days = max(1, NepaliDate::diffDays($q['to'], $q['from']) + 1);
        $f = fn ($a, $c, $k = 1, $unit = '') => $c > 0 ? Calc::show(floor($a / $c * $k * 100 + 0.5) / 100, 2).$unit : 'n/a';
        $rows = array_map(fn ($r) => ['ratio' => $r[0], 'value' => $r[1], 'meaning' => $r[2]], [
            ['Current ratio', $f($b['currentA'], $b['cl']), 'Current assets for each rupee due soon. Above 1 means bills can be covered'],
            ['Quick ratio', $f($b['currentA'] - $b['inventory'], $b['cl']), 'The same, without counting stock'],
            ['Gross margin', $f($p['gross'], $p['income'], 100, '%'), 'Left from sales after the cost of goods'],
            ['Net margin', $f($p['net'], $p['income'], 100, '%'), 'Left after everything'],
            ['Debt to equity', $f($b['loans'], $b['equity']), 'Loans for each rupee of owner money'],
            ['Stock turnover', $f($p['cogs'] * (365 / $days), $b['inventory'], 1, ' times a year'), 'How often stock is sold and replaced'],
            ['Collection days', $f($b['receivable'], $p['income'] / $days, 1, ' days'), 'How long customers take to pay'],
            ['Return on assets', $f($p['net'] * (365 / $days), $b['assets'], 100, '% a year'), 'Profit earned on what the business owns'],
        ]);

        return ['structured' => true, 'columns' => [$this->text('ratio', 'Ratio'), $this->col('value', 'Value', 'num'), $this->text('meaning', 'What it tells you')], 'rows' => $rows];
    }

    /** The health checks behind "Exceptions and integrity". */
    public function integrity(int $co): array
    {
        $out = [];
        $add = function (string $check, bool $ok, string $finding, ?string $link = null) use (&$out) {
            $out[] = ['check' => $check, 'result' => $ok ? 'OK' : 'Look', 'finding' => $finding, '_status' => $ok ? 'ok' : 'warn', ...($link ? ['_link' => $link] : [])];
        };
        $sys = fn ($key) => $this->ledger->sys($co, $key);
        $count = fn (string $sql, ...$values) => Db::one($sql, ...$values)['n'];
        $today = NepaliDate::today();

        $t = Db::one('SELECT coalesce(sum(debit),0) d, coalesce(sum(credit),0) c FROM journal_lines WHERE company_id=?', $co);
        $add('Total debits equal total credits', $t['d'] === $t['c'], $t['d'] === $t['c'] ? 'Balanced' : 'Out of balance');
        $bad = $this->ledger->verifyChain($co);
        $add('Ledger history is untouched', ! $bad, $bad ? "History was altered at $bad" : 'Every entry matches its seal');
        $gap = $this->openingOf($co, $sys('inventory'), null, '9999') - $count('SELECT coalesce(sum(value),0) n FROM stock_moves WHERE company_id=?', $co);
        $add('Stock value equals the inventory account', ! $gap, $gap ? 'Differs by Rs '.$gap / 100 : 'Match');
        $n = $count('SELECT count(*) n FROM journal_lines WHERE company_id=? AND contact_id IS NULL AND account_id IN (?,?)', $co, $sys('ar'), $sys('ap'));
        $add('Every receivable and payable has a party', ! $n, $n ? "$n lines without a party" : 'All named');
        foreach (Db::all("SELECT a.id, a.name, coalesce(sum(l.debit-l.credit),0) b FROM accounts a LEFT JOIN journal_lines l ON l.account_id=a.id WHERE a.company_id=? AND a.subtype='cash' GROUP BY a.id", $co) as $a) {
            if ($a['b'] < 0) {
                $add('Cash is never negative', false, "{$a['name']} is below zero", "/reports/gl-detail?account_id={$a['id']}");
            }
        }
        $n = $count('SELECT coalesce(sum(l.credit-l.debit),0) n FROM journal_lines l WHERE company_id=? AND account_id=?', $co, $sys('opening_equity'));
        $add('Opening balances are complete', ! $n, $n ? 'Rs '.Calc::show(abs($n) / 100).' still sits in Opening balance difference' : 'Nothing left over', '/settings/opening');
        $n = $count("SELECT count(*) n FROM documents WHERE company_id=? AND status='draft'", $co);
        $add('No papers waiting for approval', ! $n, $n ? "$n draft".($n > 1 ? 's' : '') : 'None', '/approvals');
        $n = $count("SELECT count(*) n FROM payments WHERE company_id=? AND status='approved' AND cheque_status='pending' AND cheque_date<?", $co, NepaliDate::addDays($today, -15));
        $add('Cheques cleared within 15 days', ! $n, $n ? "$n still pending" : 'None overdue', '/accounting/cheques');
        $n = $count("SELECT count(DISTINCT c.id) n FROM documents d JOIN contacts c ON c.id=d.contact_id WHERE d.company_id=? AND d.status='approved' AND d.type IN ('bill','expense') AND d.vat>0 AND (c.pan IS NULL OR c.pan='')", $co);
        $add('Suppliers with VAT bills have a PAN', ! $n, $n ? "$n suppliers without a PAN" : 'All have one', '/contacts/suppliers');
        $n = count($this->stock->low($co, $today));
        $add('Stock above reorder level', ! $n, $n ? "$n items are low" : 'All fine', '/reports/inventory-position');

        return $out;
    }

    /** @return array{0: int, 1: int} the first and last millisecond of a period in Nepal */
    private function span(array $q): array
    {
        return [strtotime("{$q['from']} 00:00:00 +05:45") * 1000, (strtotime("{$q['to']} 00:00:00 +05:45") + 86400) * 1000];
    }

    private function activity(int $co, array $q): array
    {
        return ['columns' => [$this->col('at', 'When', 'time'), $this->pick('user', 'User'), $this->pick('action', 'Action'), $this->text('detail', 'Detail'), $this->text('ip', 'Address')], 'rows' => Db::all('SELECT l.*, u.name user FROM audit_log l LEFT JOIN users u ON u.id=l.user_id WHERE l.company_id=? AND l.at BETWEEN ? AND ? ORDER BY l.id DESC LIMIT 5000', $co, ...$this->span($q))];
    }

    private function logins(int $co, array $q): array
    {
        return ['columns' => [$this->col('at', 'When', 'time'), $this->pick('user', 'User'), $this->pick('action', 'Action'), $this->text('ip', 'Address')], 'rows' => Db::all('SELECT l.*, u.name user FROM audit_log l JOIN memberships m ON m.user_id=l.user_id AND m.company_id=? JOIN users u ON u.id=l.user_id WHERE l.company_id IS NULL AND l.at BETWEEN ? AND ? ORDER BY l.id DESC LIMIT 5000', $co, ...$this->span($q))];
    }
}
