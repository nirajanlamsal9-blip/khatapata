<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Support\Calc;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\NepaliDate;

/** Quotations, orders, invoices, bills, expenses, and the notes against them. */
class Documents
{
    public const TYPES = [
        'quotation' => ['side' => 'sales', 'posts' => false, 'name' => 'Quotation'], 'sales_order' => ['side' => 'sales', 'posts' => false, 'name' => 'Sales order'],
        'invoice' => ['side' => 'sales', 'posts' => true, 'name' => 'Invoice'], 'credit_note' => ['side' => 'sales', 'posts' => true, 'name' => 'Credit note', 'against' => ['invoice']],
        'purchase_order' => ['side' => 'purchase', 'posts' => false, 'name' => 'Purchase order'], 'bill' => ['side' => 'purchase', 'posts' => true, 'name' => 'Purchase bill'],
        'expense' => ['side' => 'purchase', 'posts' => true, 'name' => 'Expense'], 'debit_note' => ['side' => 'purchase', 'posts' => true, 'name' => 'Debit note', 'against' => ['bill', 'expense']],
    ];

    private const MADE_FROM = ['sales_order' => ['quotation'], 'invoice' => ['quotation', 'sales_order'], 'bill' => ['purchase_order']];

    public function __construct(private readonly Ledger $ledger, private readonly Stock $stock, private readonly Payments $payments) {}

    public function get(int $co, int $id): array
    {
        $d = Db::own('documents', $id, $co, 'That paper');
        $people = Db::one('SELECT (SELECT name FROM users WHERE id=?) created_by_name, (SELECT name FROM users WHERE id=?) approved_by_name', $d['created_by'], $d['approved_by']);

        return [
            ...$d,
            'lines' => Db::all("SELECT l.*, p.name product_name, p.sku, p.hs_code, p.track_stock, a.name account_name,
                coalesce((SELECT sum(n.qty) FROM doc_lines n JOIN documents nd ON nd.id=n.document_id WHERE n.ref_line_id=l.id AND nd.status='approved'),0) returned
                FROM doc_lines l LEFT JOIN products p ON p.id=l.product_id LEFT JOIN accounts a ON a.id=l.account_id WHERE l.document_id=? ORDER BY l.id", $id),
            'costs' => Db::all('SELECT x.*, a.name account_name FROM doc_costs x LEFT JOIN accounts a ON a.id=x.account_id WHERE x.document_id=? ORDER BY x.id', $id),
            'contact' => $d['contact_id'] ? Db::own('contacts', $d['contact_id'], $co) : null,
            'due' => $this->due($id),
            'ref' => $d['ref_doc_id'] ? Db::one('SELECT id, number, date, type FROM documents WHERE id=? AND company_id=?', $d['ref_doc_id'], $co) : null,
            'payments' => Db::all('SELECT p.id, p.number, p.type, p.date, a.amount FROM allocations a JOIN payments p ON p.id=a.payment_id WHERE a.document_id=? AND a.company_id=?', $id, $co),
            'notes_against' => Db::all("SELECT id, number, type, date, payable, status FROM documents WHERE ref_doc_id=? AND company_id=? AND status<>'draft'", $id, $co),
            'journal' => Db::all('SELECT j.number, j.kind, a.code, a.name, l.debit, l.credit FROM journals j JOIN journal_lines l ON l.journal_id=j.id JOIN accounts a ON a.id=l.account_id
                WHERE j.company_id=? AND ((j.kind=? AND j.source_id=?) OR j.reverses_id IN (SELECT id FROM journals WHERE company_id=? AND kind=? AND source_id=?)) ORDER BY l.id', $co, $d['type'], $id, $co, $d['type'], $id),
            ...$people,
        ];
    }

    public function due(int $id): int
    {
        return Db::one('SELECT due FROM doc_due WHERE id=?', $id)['due'];
    }

    private function buildLines(Ctx $ctx, string $type, array $input): array
    {
        $sales = self::TYPES[$type]['side'] === 'sales';
        $registered = Db::one('SELECT vat_registered v FROM companies WHERE id=?', $ctx->co)['v'];

        return array_map(function ($l) use ($ctx, $sales, $registered) {
            $p = $l['product_id'] ?? null ? Db::own('products', $l['product_id'], $ctx->co, 'Product') : null;
            $toStock = $p && $p['track_stock'] && ! $sales;
            $account_id = $toStock ? $this->ledger->sys($ctx->co, 'inventory') : ($l['account_id'] ?? null ?: $this->ledger->sys($ctx->co, $sales ? 'sales' : 'purchase_exp'));
            $a = Db::own('accounts', $account_id, $ctx->co, 'Account');
            if (! $toStock) {
                $fits = $sales ? $a['type'] === 'income'
                    : ($a['type'] === 'expense' || in_array($a['subtype'], ['fixed_asset', 'current_asset'], true)) && ! in_array($a['system_key'], ['ar', 'inventory', 'vat_in', 'tds_recv'], true);
                if (! $fits) {
                    throw new Bad("{$a['name']} cannot be used on this line. Pick ".($sales ? 'an income' : 'an expense or asset').' account');
                }
            }

            return [
                'product_id' => $p['id'] ?? null, 'account_id' => $account_id, 'description' => $l['description'] ?? null ?: ($p['name'] ?? $a['name']), 'unit' => $l['unit'] ?? null, 'qty' => $l['qty'], 'rate' => $l['rate'], 'disc_bp' => $l['disc_bp'],
                // a business that is not registered for VAT cannot charge it
                'tax' => $sales && ! $registered && Calc::vat($l['tax']) ? 'EX' : $l['tax'],
            ];
        }, $input['lines']);
    }

    /** The additional costs of a purchase bill, each checked against where its money comes from. */
    private function buildCosts(int $co, array $costs): array
    {
        foreach ($costs as $x) {
            if ($x['account_id'] ?? null) {
                $a = Db::own('accounts', $x['account_id'], $co, 'Account');
                if (! in_array($a['subtype'], ['cash', 'bank'], true) && $a['system_key'] !== 'customs_payable' && ! ($a['type'] === 'expense' && ! $a['system_key'])) {
                    throw new Bad("{$a['name']} cannot be used for an additional cost. Pick a cash, bank, customs or expense account");
                }
            }
        }

        return $costs;
    }

    /** Shares the additional costs over the lines by value or by quantity. The shares always add up to the costs. */
    private function shareCosts(array $lines, int $costs, string $by): array
    {
        $key = $by === 'qty' ? 'qty' : 'net';
        $all = array_sum(array_column($lines, $key));
        $seen = $given = 0;
        foreach ($lines as $i => $l) {
            $seen += $l[$key];
            $lines[$i]['extra'] = ($costs ? Calc::mulDiv($costs, $seen, $all) : 0) - $given;
            $given += $lines[$i]['extra'];
        }

        return $lines;
    }

    /** Lines of a credit or debit note are a share of the original lines, so the VAT always matches what was billed. */
    private function buildNote(Ctx $ctx, string $type, array $input, ?int $id): array
    {
        $src = Db::own('documents', $input['ref_doc_id'], $ctx->co, 'The original bill');
        if (! in_array($src['type'], self::TYPES[$type]['against'], true) || $src['status'] !== 'approved') {
            throw new Bad('Pick an approved original to return against');
        }
        if ($input['date'] < $src['date']) {
            throw new Bad('The return cannot be dated before the original');
        }
        $lines = [];
        foreach (array_filter($input['lines'], fn ($l) => $l['qty'] > 0) as $l) {
            $o = Db::one('SELECT * FROM doc_lines WHERE id=? AND document_id=?', $l['ref_line_id'], $src['id']) ?? throw new Bad('That line is not on the original');
            $before = Db::one("SELECT coalesce(sum(n.qty),0) qty, coalesce(sum(n.net),0) net, coalesce(sum(n.vat),0) vat, coalesce(sum(n.entered),0) entered
                FROM doc_lines n JOIN documents d ON d.id=n.document_id WHERE n.ref_line_id=? AND d.status='approved' AND d.id<>?", $o['id'], $id ?? 0);
            if ($before['qty'] + $l['qty'] > $o['qty']) {
                throw new Bad("{$o['description']}: only ".(($o['qty'] - $before['qty']) / 1000).' left to return');
            }
            $share = fn ($f) => Calc::mulDiv($o[$f], $before['qty'] + $l['qty'], $o['qty']) - $before[$f];
            $lines[] = ['product_id' => $o['product_id'], 'account_id' => $o['account_id'], 'description' => $o['description'], 'unit' => $o['unit'], 'qty' => $l['qty'], 'rate' => $o['rate'], 'disc_bp' => $o['disc_bp'], 'tax' => $o['tax'], 'entered' => $share('entered'), 'net' => $share('net'), 'vat' => $share('vat'), 'ref_line_id' => $o['id']];
        }
        if (count(array_unique(array_column($lines, 'ref_line_id'))) !== count($lines)) {
            throw new Bad('The same line is listed twice');
        }
        $net = array_sum(array_column($lines, 'net'));
        $vat = array_sum(array_column($lines, 'vat'));

        return ['src' => $src, 'lines' => $lines, 'subtotal' => $net, 'discount' => 0, 'net' => $net, 'vat' => $vat, ...Calc::kinds($lines), 'total' => $net + $vat, 'tds' => $src['net'] ? Calc::mulDiv($src['tds'], $net, $src['net']) : 0];
    }

    /** Makes a paper, or changes a draft when $id is given. With $approve it goes straight into the ledger. */
    public function save(Ctx $ctx, string $type, array $input, ?int $id = null, bool $approve = false): int
    {
        $D = self::TYPES[$type];
        $note = isset($D['against']);
        $purchase = $D['side'] === 'purchase';
        $input += ['reference' => null, 'notes' => null, 'reason' => null, 'customs_no' => null, 'customs_date' => null, 'trade_country' => null, 'is_export' => false, 'costs' => [], 'cost_split' => 'value', 'inclusive' => false, 'discount' => 0, 'tds_bp' => 0, 'due_date' => null, 'warehouse_id' => null, 'is_import' => false, 'from_doc_id' => null, 'contact_id' => null, 'pay' => null];

        return Db::tx(function () use ($ctx, $type, $input, $id, $approve, $D, $note, $purchase) {
            $co = $ctx->co;
            if ($id) {
                $old = Db::own('documents', $id, $co, 'That paper');
                if ($old['type'] !== $type || $old['status'] !== 'draft') {
                    throw new Bad('Only drafts can be edited. Cancel this one and make a new one');
                }
            }
            $this->ledger->assertOpen($co, $input['date']);
            $contact_id = $input['contact_id'];
            $extra = [];
            if ($note) {
                $calc = $this->buildNote($ctx, $type, $input, $id);
                $src = $calc['src'];
                $contact_id = $src['contact_id'];
                $extra = ['ref_doc_id' => $src['id'], 'warehouse_id' => $src['warehouse_id'], 'tds_bp' => $src['tds_bp'], 'restock' => (int) $input['restock']];
                $import = $src['is_import'];
                $export = $src['is_export'];
                $trade = ['trade_country' => $src['trade_country']]; // the customs papers of a return are its own
            } else {
                $lines = $this->buildLines($ctx, $type, $input);
                if ($input['discount'] > Calc::document($lines, inclusive: $input['inclusive'])['subtotal']) {
                    throw new Bad('The discount is larger than the bill');
                }
                $calc = Calc::document($lines, $input['discount'], $input['inclusive'], $input['tds_bp']);
                $import = (int) ($type === 'bill' && $input['is_import']);
                $export = (int) ($type === 'invoice' && $input['is_export']);
                $abroad = $import || $export;
                $trade = ['trade_country' => $abroad ? $input['trade_country'] : null, 'customs_no' => $abroad ? $input['customs_no'] : null, 'customs_date' => $abroad ? $input['customs_date'] : null];
            }
            if (! $calc['lines']) {
                throw new Bad('Add at least one line');
            }
            $costs = $type === 'bill' ? $this->buildCosts($co, $input['costs']) : [];
            $added = array_sum(array_column($costs, 'amount'));
            $owed = array_sum(array_column(array_filter($costs, fn ($x) => ! ($x['account_id'] ?? null)), 'amount')); // charged by this supplier
            if ($calc['total'] + $added > 10_000_000_000_000) {
                throw new Bad('That amount is too large');
            }
            if ($D['posts'] && $calc['total'] <= 0) {
                throw new Bad('The total must be more than zero');
            }
            if (! $contact_id) {
                throw new Bad($purchase ? 'Pick a supplier' : 'Pick a customer');
            }
            $c = Db::own('contacts', $contact_id, $co, $purchase ? 'Supplier' : 'Customer');
            if ($c['kind'] === 'lead') {
                Db::run("UPDATE contacts SET kind='customer' WHERE id=?", $c['id']);
            }
            if (! $note) {
                $extra['due_date'] = $input['due_date'] ?: NepaliDate::addDays($input['date'], $c['credit_days']);
                if ($extra['due_date'] < $input['date']) {
                    throw new Bad('The due date is before the bill date');
                }
            }
            if (in_array($type, ['bill', 'expense'], true) && $input['reference']) {
                $twin = Db::one("SELECT number FROM documents WHERE company_id=? AND type IN ('bill','expense') AND contact_id=? AND reference=? COLLATE NOCASE AND status<>'void' AND id<>?", $co, $contact_id, $input['reference'], $id ?? 0);
                if ($twin) {
                    throw new Bad("This supplier's bill {$input['reference']} is already entered".($twin['number'] ? " as {$twin['number']}" : ''));
                }
            }
            if (! $note) {
                $extra['warehouse_id'] = $input['warehouse_id'] ? Db::own('warehouses', $input['warehouse_id'], $co, 'Warehouse')['id'] : Db::one('SELECT id FROM warehouses WHERE company_id=? ORDER BY id LIMIT 1', $co)['id'];
            }
            if ($input['from_doc_id'] && ! $id) {
                $from = Db::own('documents', $input['from_doc_id'], $co, 'The source paper');
                if (! in_array($from['type'], self::MADE_FROM[$type] ?? [], true) || $from['status'] !== 'approved') {
                    throw new Bad('That paper was already converted or cancelled');
                }
                $extra['from_doc_id'] = $from['id'];
                Db::run("UPDATE documents SET status='converted' WHERE id=?", $from['id']);
            }
            $row = [
                'contact_id' => $contact_id, 'date' => $input['date'], 'reference' => $input['reference'], 'inclusive' => (int) $input['inclusive'], 'subtotal' => $calc['subtotal'], 'discount' => $calc['discount'],
                'net' => $calc['net'], 'taxable' => $calc['taxable'], 'exempt' => $calc['exempt'], 'zero' => $calc['zero'], 'vat' => $calc['vat'], 'total' => $calc['total'],
                'tds_bp' => $purchase ? $input['tds_bp'] : 0, 'tds' => $purchase ? $calc['tds'] : 0,
                'notes' => $input['notes'], 'reason' => $input['reason'], 'is_import' => $import, 'is_export' => $export, 'cost_split' => $input['cost_split'], ...$trade, ...$extra,
            ];
            $row['payable'] = $row['total'] - $row['tds'] - ($import ? $row['vat'] : 0) + $owed; // import VAT goes to customs, not the supplier
            if ($id) {
                Db::update('documents', $id, $row, $co);
                Db::run('DELETE FROM doc_lines WHERE document_id=?', $id);
                Db::run('DELETE FROM doc_costs WHERE document_id=?', $id);
            } else {
                $number = $D['posts'] ? null : $this->ledger->nextNumber($co, $type, $input['date']);
                $id = Db::insert('documents', $row + ['company_id' => $co, 'type' => $type, 'status' => $D['posts'] ? 'draft' : 'approved', 'number' => $number, 'created_by' => $ctx->uid, 'created_at' => Clock::ms()]);
                Db::audit($ctx, "{$D['name']} created", $number ?? "draft #$id");
            }
            foreach ($added ? $this->shareCosts($calc['lines'], $added, $input['cost_split']) : $calc['lines'] as $l) {
                Db::insert('doc_lines', [...$l, 'document_id' => $id, 'company_id' => $co]);
            }
            foreach ($costs as $x) {
                Db::insert('doc_costs', ['document_id' => $id, 'company_id' => $co, 'name' => $x['name'], 'account_id' => $x['account_id'] ?? null, 'amount' => $x['amount']]);
            }
            if ($approve && $D['posts']) {
                $this->approve($ctx, $id);
                if ($input['pay'] && ! $note) {
                    $due = $this->due($id);
                    $this->payments->create($ctx, [...$input['pay'], 'type' => $type === 'invoice' ? 'receipt' : 'payment', 'contact_id' => $contact_id, 'date' => $input['date'], 'amount' => $due, 'allocations' => [['document_id' => $id, 'amount' => $due]]]);
                }
            }

            return $id;
        });
    }

    public function approve(Ctx $ctx, int $id): int
    {
        return Db::tx(function () use ($ctx, $id) {
            $co = $ctx->co;
            $d = Db::own('documents', $id, $co, 'That paper');
            $type = $d['type'];
            $D = self::TYPES[$type];
            $note = isset($D['against']);
            if ($d['status'] !== 'draft') {
                throw new Bad('That is already approved');
            }
            $this->ledger->assertOpen($co, $d['date']);
            $sys = fn ($key) => $this->ledger->sys($co, $key);
            $lines = Db::all('SELECT l.*, p.track_stock FROM doc_lines l LEFT JOIN products p ON p.id=l.product_id WHERE document_id=? ORDER BY l.id', $id);
            $contact = Db::own('contacts', $d['contact_id'], $co);
            if ($type === 'invoice' && $contact['credit_limit'] && $this->ledger->balance($co, $sys('ar'), $contact['id']) + $d['payable'] > $contact['credit_limit']) {
                throw new Bad("This takes {$contact['name']} over the credit limit set on the customer");
            }
            if ($note) {
                if (Db::own('documents', $d['ref_doc_id'], $co)['status'] !== 'approved') {
                    throw new Bad('The original was cancelled');
                }
                foreach ($lines as $l) {
                    $o = Db::one("SELECT o.qty, (SELECT coalesce(sum(n.qty),0) FROM doc_lines n JOIN documents x ON x.id=n.document_id WHERE n.ref_line_id=o.id AND x.status='approved') r FROM doc_lines o WHERE o.id=?", $l['ref_line_id']);
                    if ($o['r'] + $l['qty'] > $o['qty']) {
                        throw new Bad("{$l['description']}: more than was billed has already been returned");
                    }
                }
            }
            if ($D['side'] === 'sales') { // keep invoice numbers and dates in the same order
                if ($d['date'] > NepaliDate::today()) {
                    throw new Bad("{$D['name']}s cannot be dated in the future");
                }
                $fy = NepaliDate::fiscalYear($d['date']);
                $last = Db::one("SELECT max(date) m FROM documents WHERE company_id=? AND type=? AND status<>'draft' AND date BETWEEN ? AND ?", $co, $type, $fy['start'], $fy['end'])['m'];
                if ($last && $d['date'] < $last) {
                    throw new Bad("{$D['name']} numbers must follow the date. The last one is dated $last AD (".NepaliDate::toBs($last).' BS), so use that date or later');
                }
            }
            $number = $this->ledger->nextNumber($co, $type, $d['date']);
            $who = $d['contact_id'];
            $cost = $gap = 0;
            $by = []; // net per account
            foreach ($lines as $l) {
                $move = ['product_id' => $l['product_id'], 'warehouse_id' => $d['warehouse_id'], 'date' => $d['date'], 'kind' => $type, 'source_id' => $id, 'number' => $number, 'qty' => $l['qty']];
                if ($l['track_stock'] && $l['qty']) {
                    if ($type === 'invoice') {
                        $value = $this->stock->out($ctx, $move);
                        Db::run('UPDATE doc_lines SET cost=? WHERE id=?', $value, $l['id']);
                        $cost += $value;
                    } elseif ($type === 'bill') {
                        $this->stock->in($ctx, $move + ['value' => $l['net'] + $l['extra']]);
                    } elseif ($type === 'credit_note' && $d['restock']) {
                        $o = Db::one('SELECT qty, cost FROM doc_lines WHERE id=?', $l['ref_line_id']);
                        $before = Db::one("SELECT coalesce(sum(n.qty),0) qty, coalesce(sum(n.cost),0) cost FROM doc_lines n JOIN documents x ON x.id=n.document_id WHERE n.ref_line_id=? AND x.status='approved' AND x.restock=1", $l['ref_line_id']);
                        $value = Calc::mulDiv($o['cost'], $before['qty'] + $l['qty'], $o['qty']) - $before['cost'];
                        $this->stock->in($ctx, $move + ['value' => $value]);
                        Db::run('UPDATE doc_lines SET cost=? WHERE id=?', $value, $l['id']);
                        $cost += $value;
                    } elseif ($type === 'debit_note' && $d['restock']) {
                        $gap += $this->stock->out($ctx, $move) - $l['net'];
                    }
                }
                $account = match (true) {
                    $type === 'credit_note' => $sys('sales_return'),
                    $type === 'debit_note' && $l['track_stock'] && ! $d['restock'] => $sys('stock_adjust'), // price allowance: goods stay
                    default => $l['account_id'],
                };
                $by[$account] = ($by[$account] ?? 0) + $l['net'] + $l['extra'];
            }
            // +1: money to receive (invoice) or a cost to us (bill). -1: its return.
            $s = $note ? -1 : 1;
            $out = [];
            if ($D['side'] === 'sales') {
                $out[] = ['account_id' => $sys('ar'), 'contact_id' => $who, 'debit' => $s * $d['payable']];
                foreach ($by as $account => $net) {
                    $out[] = ['account_id' => $account, 'credit' => $s * $net];
                }
                array_push($out, ['account_id' => $sys('vat_out'), 'credit' => $s * $d['vat']], ['account_id' => $sys('cogs'), 'debit' => $s * $cost], ['account_id' => $sys('inventory'), 'credit' => $s * $cost]);
            } else {
                foreach ($by as $account => $net) {
                    $out[] = ['account_id' => $account, 'debit' => $s * $net];
                }
                $out[] = ['account_id' => $sys('vat_in'), 'debit' => $s * $d['vat']];
                if ($d['is_import']) {
                    $out[] = ['account_id' => $sys('customs_payable'), 'credit' => $s * $d['vat']];
                }
                foreach (Db::all('SELECT account_id, amount FROM doc_costs WHERE document_id=? AND account_id IS NOT NULL ORDER BY id', $id) as $x) {
                    $out[] = ['account_id' => $x['account_id'], 'credit' => $x['amount']];
                }
                array_push($out, ['account_id' => $sys('tds_payable'), 'contact_id' => $who, 'credit' => $s * $d['tds']], ['account_id' => $sys('ap'), 'contact_id' => $who, 'credit' => $s * $d['payable']]);
                // goods leave at average cost; the gap to the bill price is a stock variance
                array_push($out, ['account_id' => $sys('inventory'), 'credit' => $gap], ['account_id' => $sys('stock_adjust'), 'debit' => $gap]);
            }
            $this->ledger->post($ctx, [
                'date' => $d['date'], 'kind' => $type, 'number' => $number, 'source_id' => $id, 'lines' => $out,
                'narration' => "{$D['name']} ".($d['reference'] ? "{$d['reference']} " : '').($D['side'] === 'sales' ? 'to' : 'from')." {$contact['name']}",
            ]);
            Db::run("UPDATE documents SET status='approved', number=?, approved_by=?, approved_at=? WHERE id=?", $number, $ctx->uid, Clock::ms(), $id);
            Db::audit($ctx, "{$D['name']} approved", $number);

            return $id;
        });
    }

    public function void(Ctx $ctx, int $id, string $reason): void
    {
        Db::tx(function () use ($ctx, $id, $reason) {
            $co = $ctx->co;
            $d = Db::own('documents', $id, $co, 'That paper');
            $D = self::TYPES[$d['type']];
            match ($d['status']) {
                'draft' => throw new Bad('Delete the draft instead'),
                'void' => throw new Bad('That is already cancelled'),
                'converted' => throw new Bad('That was converted into another paper. Cancel the later one instead'),
                default => null,
            };
            if ($D['posts']) {
                $this->ledger->assertOpen($co, $d['date']);
                if (Db::one('SELECT 1 x FROM allocations WHERE document_id=?', $id)) {
                    throw new Bad('A payment is matched to this. Cancel or re-match the payment first');
                }
                if (Db::one("SELECT 1 x FROM documents WHERE ref_doc_id=? AND status='approved'", $id)) {
                    throw new Bad('A return exists against this. Cancel the return first');
                }
                $j = Db::one('SELECT id FROM journals WHERE company_id=? AND kind=? AND source_id=?', $co, $d['type'], $id);
                $extra = [];
                foreach (Db::all('SELECT * FROM stock_moves WHERE company_id=? AND kind=? AND source_id=?', $co, $d['type'], $id) as $m) {
                    $back = ['product_id' => $m['product_id'], 'warehouse_id' => $m['warehouse_id'], 'date' => $d['date'], 'kind' => 'reversal', 'source_id' => $id, 'number' => $d['number']];
                    if ($m['qty'] < 0) {
                        $this->stock->in($ctx, $back + ['qty' => -$m['qty'], 'value' => -$m['value']]);
                    } else { // goods may have changed in average cost since; book the difference
                        $diff = $this->stock->out($ctx, $back + ['qty' => $m['qty']]) - $m['value'];
                        array_push($extra, ['account_id' => $this->ledger->sys($co, 'inventory'), 'credit' => $diff], ['account_id' => $this->ledger->sys($co, 'stock_adjust'), 'debit' => $diff]);
                    }
                }
                $this->ledger->reverse($ctx, $j['id'], $reason, $extra);
            }
            $this->reopenSource($d);
            Db::run("UPDATE documents SET status='void', void_reason=? WHERE id=?", $reason, $id);
            Db::audit($ctx, "{$D['name']} cancelled", "{$d['number']}: $reason");
        });
    }

    public function deleteDraft(Ctx $ctx, int $id): void
    {
        Db::tx(function () use ($ctx, $id) {
            $d = Db::own('documents', $id, $ctx->co, 'That paper');
            if ($d['status'] !== 'draft') {
                throw new Bad('Only drafts can be deleted. Cancel this one instead');
            }
            $this->reopenSource($d);
            Db::run('UPDATE files SET document_id=NULL WHERE document_id=?', $id);
            Db::run('DELETE FROM doc_lines WHERE document_id=?', $id);
            Db::run('DELETE FROM doc_costs WHERE document_id=?', $id);
            Db::run('DELETE FROM documents WHERE id=?', $id);
            Db::audit($ctx, self::TYPES[$d['type']]['name'].' draft deleted', "draft #$id");
        });
    }

    /** The quotation or order it was made from can be used again. */
    private function reopenSource(array $d): void
    {
        if ($d['from_doc_id']) {
            Db::run("UPDATE documents SET status='approved' WHERE id=? AND status='converted'", $d['from_doc_id']);
        }
    }
}
