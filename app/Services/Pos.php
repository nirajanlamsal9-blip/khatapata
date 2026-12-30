<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\NepaliDate;

/** The counter. Every sale is an ordinary approved invoice, so stock, VAT and the ledger follow by themselves. */
class Pos
{
    public function __construct(private readonly Documents $documents, private readonly Payments $payments) {}

    /** Owners, admins and accountants always; sales staff when the company allows it. */
    public function maySell(Ctx $ctx): bool
    {
        return $ctx->can('approve') || ($ctx->can('sales.write') && Db::one('SELECT pos_sales p FROM companies WHERE id=?', $ctx->co)['p']);
    }

    private function walkIn(int $co): int
    {
        return Db::one("SELECT id FROM contacts WHERE company_id=? AND name='Cash customer' ORDER BY id LIMIT 1", $co)['id'] ?? Db::insert('contacts', ['company_id' => $co, 'kind' => 'customer', 'name' => 'Cash customer']);
    }

    /**
     * One bill: an approved invoice, and a receipt for each way it was paid. What is not paid stays on the customer.
     *
     * @return array{id: int, change: int}
     */
    public function sell(Ctx $ctx, array $b): array
    {
        return Db::tx(function () use ($ctx, $b) {
            $co = $ctx->co;
            if ($again = Db::one('SELECT document_id id, change_due change FROM pos_sales WHERE company_id=? AND key=?', $co, $b['key'])) {
                return $again; // the same sale sent twice, after a slow connection
            }
            if (! $ctx->can('approve') && ($b['discount'] || array_filter($b['lines'], fn ($l) => $l['disc_bp'] || $l['rate'] !== null))) {
                throw new Bad('Ask an owner, admin or accountant to give a discount or change a rate', 403);
            }
            $lines = array_map(function ($l) use ($co) {
                $p = Db::own('products', $l['product_id'], $co, 'Item');
                if (! $p['active']) {
                    throw new Bad("{$p['name']} is not active");
                }

                return ['product_id' => $p['id'], 'qty' => $l['qty'], 'rate' => $l['rate'] ?? $p['sale_rate'], 'disc_bp' => $l['disc_bp'], 'tax' => $p['tax'], 'unit' => $p['unit_id'] ? Db::one('SELECT symbol FROM units WHERE id=?', $p['unit_id'])['symbol'] : null];
            }, $b['lines']);
            foreach ($b['pays'] as $x) {
                $a = Db::own('accounts', $x['account_id'], $co, 'Bank or cash account');
                if (($x['method'] === 'cash') !== ($a['subtype'] === 'cash') || ! in_array($a['subtype'], ['cash', 'bank'], true)) {
                    throw new Bad($x['method'] === 'cash' ? 'Pick a cash account for cash' : 'Pick a bank or wallet account for that payment');
                }
            }
            $amounts = array_column($b['pays'], 'amount', 'method');
            if (count($amounts) !== count($b['pays'])) {
                throw new Bad('Each way of paying can be used once');
            }
            $usual = $this->walkIn($co);
            $contact_id = $b['contact_id'] ?? $usual;
            $date = NepaliDate::today();
            $id = $this->documents->save($ctx, 'invoice', ['date' => $date, 'contact_id' => $contact_id, 'lines' => $lines, 'discount' => $b['discount'], 'inclusive' => (bool) Db::one('SELECT pos_inclusive p FROM companies WHERE id=?', $co)['p'], 'notes' => $b['notes']], approve: true);
            $total = Db::one('SELECT total FROM documents WHERE id=?', $id)['total'];
            $paid = array_sum($amounts);
            $cash = $amounts['cash'] ?? 0;
            if ($paid > $total) {
                throw new Bad('The payments add up to more than the bill');
            }
            if ($paid < $total && $contact_id === $usual) {
                throw new Bad('Pick a customer to leave money on credit');
            }
            $tendered = $cash ? $b['tendered'] ?? $cash : 0;
            if ($tendered < $cash) {
                throw new Bad('The cash received is less than the cash part of the bill');
            }
            foreach ($b['pays'] as $x) {
                $this->payments->create($ctx, ['type' => 'receipt', 'contact_id' => $contact_id, 'date' => $date, 'amount' => $x['amount'], 'account_id' => $x['account_id'], 'method' => $x['method'], 'allocations' => [['document_id' => $id, 'amount' => $x['amount']]]]);
            }
            $ways = [...array_keys($amounts), ...($paid < $total ? ['credit'] : [])];
            Db::insert('pos_sales', ['document_id' => $id, 'company_id' => $co, 'method' => count($ways) > 1 ? 'mixed' : $ways[0], 'tendered' => $tendered, 'change_due' => $tendered - $cash, 'key' => $b['key']]);
            if ($b['hold_id']) {
                Db::run('DELETE FROM pos_holds WHERE id=? AND company_id=?', $b['hold_id'], $co);
            }

            return ['id' => $id, 'change' => $tendered - $cash];
        });
    }

    private function pays(int $id): array
    {
        return Db::all('SELECT p.method, a.amount FROM allocations a JOIN payments p ON p.id=a.payment_id WHERE a.document_id=? ORDER BY p.id', $id);
    }

    /** How a POS bill was paid, for its receipt. Null for an invoice made elsewhere. */
    public function receipt(int $co, int $id): ?array
    {
        $s = Db::one('SELECT s.tendered, s.change_due, d.total, d.payable, x.due FROM pos_sales s JOIN documents d ON d.id=s.document_id JOIN doc_due x ON x.id=d.id WHERE s.company_id=? AND s.document_id=?', $co, $id);

        return $s ? [...$s, 'pays' => $this->pays($id)] : null;
    }

    /** One day's POS bills. People who cannot see the books get only their own. */
    public function day(Ctx $ctx, string $date): array
    {
        $rows = Db::all('SELECT d.id, d.number, d.total, d.status, d.created_at, x.due, c.name contact, u.name user, s.method FROM pos_sales s JOIN documents d ON d.id=s.document_id JOIN doc_due x ON x.id=d.id JOIN contacts c ON c.id=d.contact_id LEFT JOIN users u ON u.id=d.created_by
            WHERE s.company_id=? AND d.date=? AND (? OR d.created_by=?) ORDER BY d.id DESC LIMIT 1000', $ctx->co, $date, $ctx->can('books.read'), $ctx->uid);
        $live = array_filter($rows, fn ($r) => $r['status'] === 'approved');
        $ways = [];
        foreach ($live as $r) {
            foreach ($this->pays($r['id']) as $p) {
                $ways[$p['method']] = ($ways[$p['method']] ?? 0) + $p['amount'];
            }
        }

        return ['rows' => $rows, 'bills' => count($live), 'total' => array_sum(array_column($live, 'total')), 'due' => array_sum(array_map(fn ($r) => max(0, $r['due']), $live)), 'ways' => (object) $ways];
    }

    public function counter(int $co): array
    {
        return [
            'accounts' => Db::all("SELECT id, name, subtype FROM accounts WHERE company_id=? AND subtype IN ('cash','bank') AND active=1 ORDER BY code", $co),
            'holds' => array_map(fn ($h) => ['cart' => json_decode($h['cart'])] + $h, Db::all('SELECT h.id, h.label, h.cart, h.created_at, u.name user FROM pos_holds h LEFT JOIN users u ON u.id=h.created_by WHERE h.company_id=? ORDER BY h.id', $co)),
        ];
    }
}
