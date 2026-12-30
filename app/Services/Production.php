<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Support\Calc;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\NepaliDate;

/** Recipes, batches made from them, and work orders. */
class Production
{
    private const OPEN = "w.status IN ('planned','started')";

    public function __construct(private readonly Ledger $ledger, private readonly Stock $stock) {}

    private function linesOf(int $co, int $bom): array
    {
        return Db::all('SELECT l.product_id, l.qty, p.name, p.sku, u.symbol unit FROM bom_lines l JOIN products p ON p.id=l.product_id LEFT JOIN units u ON u.id=p.unit_id WHERE l.bom_id=? AND l.company_id=? ORDER BY l.id', $bom, $co);
    }

    /** Recipes with today's cost of the parts and how many could be made from stock in hand. */
    public function recipes(int $co): array
    {
        return array_map(function ($b) use ($co) {
            $cost = 0;
            $can = null;
            $lines = array_map(function ($l) use ($co, $b, &$cost, &$can) {
                $s = $this->stock->onHand($co, $l['product_id']);
                $c = $s['qty'] > 0 ? Calc::mulDiv($s['value'], $l['qty'], $s['qty']) : 0;
                $cost += $c;
                $can = min($can ?? PHP_INT_MAX, (int) floor(max(0, $s['qty']) * $b['qty'] / $l['qty']));

                return [...$l, 'stock' => $s['qty'], 'cost' => $c];
            }, $this->linesOf($co, $b['id']));

            return [...$b, 'lines' => $lines, 'cost' => $cost, 'can' => $can ?? 0];
        }, Db::all('SELECT b.*, p.name, p.sku, p.sale_rate, u.symbol unit FROM boms b JOIN products p ON p.id=b.product_id LEFT JOIN units u ON u.id=p.unit_id WHERE b.company_id=? ORDER BY p.name, b.id', $co));
    }

    public function saveRecipe(Ctx $ctx, array $b, ?int $id = null): int
    {
        return Db::tx(function () use ($ctx, $b, $id) {
            $p = Db::own('products', $b['product_id'], $ctx->co, 'Item');
            if (! $p['track_stock']) {
                throw new Bad("{$p['name']} does not keep a stock count, so it cannot be made here");
            }
            $seen = [];
            foreach ($b['lines'] as $l) {
                $x = Db::own('products', $l['product_id'], $ctx->co, 'Item');
                if ($x['id'] === $p['id']) {
                    throw new Bad('An item cannot be part of its own recipe');
                }
                if (! $x['track_stock']) {
                    throw new Bad("{$x['name']} does not keep a stock count. Add its cost under labour and other costs instead");
                }
                if (isset($seen[$x['id']])) {
                    throw new Bad("{$x['name']} is listed twice");
                }
                $seen[$x['id']] = true;
            }
            $row = ['product_id' => $p['id'], 'qty' => $b['qty'], 'notes' => $b['notes'], 'labour' => $b['labour'], 'active' => (int) $b['active']];
            if ($id) {
                Db::own('boms', $id, $ctx->co, 'That recipe');
                Db::update('boms', $id, $row, $ctx->co);
                Db::run('DELETE FROM bom_lines WHERE bom_id=? AND company_id=?', $id, $ctx->co);
            } else {
                $id = Db::insert('boms', $row + ['company_id' => $ctx->co]);
            }
            foreach ($b['lines'] as $l) {
                Db::insert('bom_lines', ['bom_id' => $id, 'company_id' => $ctx->co, 'product_id' => $l['product_id'], 'qty' => $l['qty']]);
            }
            Db::audit($ctx, 'Recipe saved', $p['name']);

            return $id;
        });
    }

    /**
     * Parts leave stock at average cost. The good pieces come in at what the parts cost, plus labour and other costs,
     * less the value given to by-products. Rejected pieces are not stocked, so their cost falls on the good ones.
     * 'used' is what was really used, when it differs from the recipe.
     */
    public function make(Ctx $ctx, array $b): int
    {
        $b += ['rejected' => 0, 'used' => null, 'byproducts' => [], 'overhead' => 0, 'account_id' => null, 'batch_no' => null, 'expiry_date' => null, 'notes' => null];

        return Db::tx(function () use ($ctx, $b) {
            $co = $ctx->co;
            $this->ledger->assertOpen($co, $b['date']);
            $bom = Db::own('boms', $b['bom_id'], $co, 'That recipe');
            $p = Db::own('products', $bom['product_id'], $co, 'Item');
            $wh = Db::own('warehouses', $b['warehouse_id'], $co, 'Warehouse');
            if ($b['overhead']) {
                $a = Db::own('accounts', $b['account_id'], $co, 'Account');
                if ($a['type'] !== 'expense' || in_array($a['system_key'], ['cogs', 'stock_adjust'], true)) {
                    throw new Bad('Pick the expense account where the labour or other cost was booked');
                }
            }
            if ($b['expiry_date'] && $b['expiry_date'] <= $b['date']) {
                throw new Bad('The expiry date must be after the day it was made');
            }
            $number = $this->ledger->nextNumber($co, 'production', $b['date']);
            $id = Db::insert('productions', ['company_id' => $co, 'number' => $number, 'date' => $b['date'], 'product_id' => $p['id'], 'warehouse_id' => $wh['id'], 'qty' => $b['qty'], 'rejected' => $b['rejected'], 'materials' => 0, 'overhead' => $b['overhead'], 'batch_no' => $b['batch_no'], 'expiry_date' => $b['expiry_date'], 'notes' => $b['notes'], 'created_by' => $ctx->uid, 'created_at' => Clock::ms()]);
            $move = ['warehouse_id' => $wh['id'], 'date' => $b['date'], 'kind' => 'production', 'source_id' => $id, 'number' => $number];
            $plan = array_map(fn ($l) => ['product_id' => $l['product_id'], 'qty' => Calc::mulDiv($l['qty'], $b['qty'] + $b['rejected'], $bom['qty'])], $this->linesOf($co, $bom['id']));
            $standard = array_sum(array_map(fn ($l) => $this->stock->worth($co, $l['product_id'], $l['qty']), $plan));
            $materials = $byproduct = 0;
            $seen = [];
            foreach ($b['used'] ?? $plan as $l) {
                $x = Db::own('products', $l['product_id'], $co, 'Item');
                if ($x['id'] === $p['id']) {
                    throw new Bad('An item cannot be used to make itself');
                }
                if (! $x['track_stock']) {
                    throw new Bad("{$x['name']} does not keep a stock count");
                }
                if (isset($seen[$x['id']])) {
                    throw new Bad("{$x['name']} is listed twice");
                }
                $seen[$x['id']] = true;
                if ($l['qty'] < 1) {
                    throw new Bad('That is too little to make from this recipe');
                }
                $materials += $this->stock->out($ctx, $move + ['product_id' => $x['id'], 'qty' => $l['qty'], 'note' => "Used for {$p['name']}"]);
            }
            foreach ($b['byproducts'] as $l) {
                $x = Db::own('products', $l['product_id'], $co, 'Item');
                if ($x['id'] === $p['id'] || ! $x['track_stock']) {
                    throw new Bad('Pick a different item that keeps a stock count as the by-product');
                }
                $byproduct += $l['value'];
                if ($byproduct > $materials + $b['overhead']) {
                    throw new Bad('By-products cannot be worth more than everything that went in');
                }
                $this->stock->in($ctx, $move + ['product_id' => $x['id'], 'qty' => $l['qty'], 'value' => $l['value'], 'note' => "Left over from {$p['name']}"]);
            }
            $this->stock->in($ctx, $move + ['product_id' => $p['id'], 'qty' => $b['qty'], 'value' => $materials + $b['overhead'] - $byproduct, 'note' => 'Made']);
            $journal = $b['overhead'] ? $this->ledger->post($ctx, ['date' => $b['date'], 'kind' => 'production', 'number' => $number, 'source_id' => $id, 'narration' => "Labour and other costs in {$p['name']}", 'lines' => [
                ['account_id' => $this->ledger->sys($co, 'inventory'), 'debit' => $b['overhead']], ['account_id' => $b['account_id'], 'credit' => $b['overhead']],
            ]]) : null;
            Db::run('UPDATE productions SET materials=?, byproduct=?, standard=?, journal_id=? WHERE id=?', $materials, $byproduct, $standard, $journal, $id);
            Db::audit($ctx, 'Production recorded', "$number: {$p['name']}");

            return $id;
        });
    }

    public function void(Ctx $ctx, int $id, string $reason): void
    {
        Db::tx(function () use ($ctx, $id, $reason) {
            $co = $ctx->co;
            $r = Db::own('productions', $id, $co, 'That production');
            if ($r['status'] === 'void') {
                throw new Bad('That is already cancelled');
            }
            $this->ledger->assertOpen($co, $r['date']);
            $diff = 0;
            $back = ['date' => $r['date'], 'kind' => 'reversal', 'source_id' => $id, 'number' => $r['number'], 'warehouse_id' => $r['warehouse_id']];
            foreach (Db::all("SELECT * FROM stock_moves WHERE company_id=? AND kind='production' AND source_id=? ORDER BY qty DESC", $co, $id) as $m) {
                if ($m['qty'] > 0) {
                    $diff += $this->stock->out($ctx, $back + ['product_id' => $m['product_id'], 'qty' => $m['qty']]) - $m['value'];
                } else {
                    $this->stock->in($ctx, $back + ['product_id' => $m['product_id'], 'qty' => -$m['qty'], 'value' => -$m['value']]);
                }
            }
            // the finished item's average cost may have moved since; book the gap
            $gap = [['account_id' => $this->ledger->sys($co, 'inventory'), 'credit' => $diff], ['account_id' => $this->ledger->sys($co, 'stock_adjust'), 'debit' => $diff]];
            if ($r['journal_id']) {
                $this->ledger->reverse($ctx, $r['journal_id'], $reason, $gap);
            } elseif ($diff) {
                $this->ledger->post($ctx, ['date' => $r['date'], 'kind' => 'production', 'number' => $r['number'], 'source_id' => $id, 'narration' => "Cancels {$r['number']}: $reason", 'lines' => $gap]);
            }
            Db::run("UPDATE productions SET status='void', void_reason=? WHERE id=?", $reason, $id);
            Db::run("UPDATE work_orders SET status='started', production_id=NULL WHERE production_id=? AND company_id=?", $id, $co);
            Db::audit($ctx, 'Production cancelled', "{$r['number']}: $reason");
        });
    }

    public function batches(int $co, int $limit, int $offset): array
    {
        return [
            'total' => Db::one('SELECT count(*) n FROM productions WHERE company_id=?', $co)['n'],
            'rows' => Db::all('SELECT r.*, p.name, p.sku, w.name warehouse, u.symbol unit, x.name user FROM productions r JOIN products p ON p.id=r.product_id JOIN warehouses w ON w.id=r.warehouse_id LEFT JOIN units u ON u.id=p.unit_id LEFT JOIN users x ON x.id=r.created_by WHERE r.company_id=? ORDER BY r.date DESC, r.id DESC LIMIT ? OFFSET ?', $co, $limit, $offset),
        ];
    }

    // ---------- work orders: a promise to make something. Stock moves only when the order is finished.

    public function work(int $co, ?string $status, int $limit, int $offset): array
    {
        $where = match ($status) {
            'open' => ' AND '.self::OPEN, 'done' => " AND w.status='done'", 'cancelled' => " AND w.status='cancelled'", default => '',
        };

        return [
            'total' => Db::one("SELECT count(*) n FROM work_orders w WHERE w.company_id=?$where", $co)['n'],
            'rows' => array_map(fn ($w) => [...$w, 'lines' => $this->partsFor($co, $w)], Db::all('SELECT w.*, p.name, p.sku, u.symbol unit, h.name warehouse, r.number batch FROM work_orders w JOIN products p ON p.id=w.product_id JOIN warehouses h ON h.id=w.warehouse_id LEFT JOIN units u ON u.id=p.unit_id LEFT JOIN productions r ON r.id=w.production_id
                WHERE w.company_id=?'.$where.' ORDER BY '.self::OPEN.' DESC, w.due_date IS NULL, w.due_date, w.id DESC LIMIT ? OFFSET ?', $co, $limit, $offset)),
        ];
    }

    private function partsFor(int $co, array $w): array
    {
        $makes = Db::one('SELECT qty FROM boms WHERE id=? AND company_id=?', $w['bom_id'], $co)['qty'];

        return array_map(fn ($l) => [...$l, 'qty' => Calc::mulDiv($l['qty'], $w['qty'], $makes), 'stock' => $this->stock->onHand($co, $l['product_id'])['qty']], $this->linesOf($co, $w['bom_id']));
    }

    public function saveWork(Ctx $ctx, array $b, ?int $id = null): int
    {
        return Db::tx(function () use ($ctx, $b, $id) {
            $bom = Db::own('boms', $b['bom_id'], $ctx->co, 'That recipe');
            Db::own('warehouses', $b['warehouse_id'], $ctx->co, 'Warehouse');
            if (! $bom['active']) {
                throw new Bad('That recipe is not in use');
            }
            $row = ['bom_id' => $bom['id'], 'product_id' => $bom['product_id'], 'warehouse_id' => $b['warehouse_id'], 'qty' => $b['qty'], 'due_date' => $b['due_date'] ?? null, 'person' => $b['person'] ?? null, 'notes' => $b['notes'] ?? null];
            if ($id) {
                if (Db::own('work_orders', $id, $ctx->co, 'That work order')['status'] !== 'planned') {
                    throw new Bad('Only planned work can be changed');
                }
                Db::update('work_orders', $id, $row, $ctx->co);
            } else {
                $id = Db::insert('work_orders', $row + ['company_id' => $ctx->co, 'number' => $this->ledger->nextNumber($ctx->co, 'work_order', NepaliDate::today()), 'created_by' => $ctx->uid, 'created_at' => Clock::ms()]);
            }
            Db::audit($ctx, 'Work order saved', Db::one('SELECT number FROM work_orders WHERE id=?', $id)['number']);

            return $id;
        });
    }

    private function openWork(Ctx $ctx, int $id): array
    {
        $w = Db::own('work_orders', $id, $ctx->co, 'That work order');

        return in_array($w['status'], ['planned', 'started'], true) ? $w : throw new Bad('That work order is already closed');
    }

    public function setWork(Ctx $ctx, int $id, string $status): void
    {
        Db::tx(function () use ($ctx, $id, $status) {
            $w = $this->openWork($ctx, $id);
            if ($status !== $w['status']) {
                Db::run('UPDATE work_orders SET status=? WHERE id=?', $status, $id);
                Db::audit($ctx, $status === 'started' ? 'Work started' : 'Work order cancelled', $w['number']);
            }
        });
    }

    public function finishWork(Ctx $ctx, int $id, array $b): int
    {
        return Db::tx(function () use ($ctx, $id, $b) {
            $w = $this->openWork($ctx, $id);
            $made = $this->make($ctx, [...$b, 'bom_id' => $w['bom_id'], 'warehouse_id' => $w['warehouse_id']]);
            Db::run("UPDATE work_orders SET status='done', production_id=? WHERE id=?", $made, $id);
            Db::audit($ctx, 'Work finished', $w['number']);

            return $made;
        });
    }

    /** Everything open work needs, against stock and what is already ordered from suppliers. */
    public function materials(int $co): array
    {
        $need = [];
        foreach (Db::all('SELECT w.* FROM work_orders w WHERE w.company_id=? AND '.self::OPEN, $co) as $w) {
            foreach ($this->partsFor($co, $w) as $l) {
                $need[$l['product_id']] ??= ['id' => $l['product_id'], 'name' => $l['name'], 'sku' => $l['sku'], 'unit' => $l['unit'], 'stock' => $l['stock'], 'need' => 0, 'orders' => 0];
                $need[$l['product_id']]['need'] += $l['qty'];
                $need[$l['product_id']]['orders']++;
            }
        }
        $rows = array_map(function ($x) use ($co) {
            $ordered = Db::one("SELECT coalesce(sum(l.qty),0) q FROM doc_lines l JOIN documents d ON d.id=l.document_id WHERE d.company_id=? AND d.type='purchase_order' AND d.status='approved' AND l.product_id=?", $co, $x['id'])['q'];
            $making = Db::one('SELECT coalesce(sum(w.qty),0) q FROM work_orders w WHERE w.company_id=? AND '.self::OPEN.' AND w.product_id=?', $co, $x['id'])['q'];
            $short = max(0, $x['need'] - max(0, $x['stock']) - $ordered - $making);

            return [...$x, 'ordered' => $ordered, 'making' => $making, 'short' => $short, 'cost' => Calc::mulDiv(Db::one('SELECT purchase_rate r FROM products WHERE id=?', $x['id'])['r'], $short, 1000), 'recipe' => (bool) Db::one('SELECT 1 x FROM boms WHERE company_id=? AND product_id=? AND active=1', $co, $x['id'])];
        }, array_values($need));
        usort($rows, fn ($a, $b) => $b['short'] <=> $a['short'] ?: strcasecmp($a['name'], $b['name']));

        return $rows;
    }

    /** What was made between two dates, item by item, and batches that are near or past expiry. */
    public function report(int $co, string $from, string $to): array
    {
        $rows = array_map(function ($r) {
            $total = $r['materials'] + $r['overhead'] - $r['byproduct'];

            return [...$r, 'total' => $total, 'each' => Calc::mulDiv($total, 1000, $r['qty'])];
        }, Db::all("SELECT p.id, p.name, p.sku, p.sale_rate, u.symbol unit, count(*) batches, sum(r.qty) qty, sum(r.rejected) rejected, sum(r.materials) materials, sum(r.standard) standard, sum(r.overhead) overhead, sum(r.byproduct) byproduct FROM productions r JOIN products p ON p.id=r.product_id LEFT JOIN units u ON u.id=p.unit_id WHERE r.company_id=? AND r.status='approved' AND r.date BETWEEN ? AND ? GROUP BY p.id ORDER BY p.name", $co, $from, $to));

        return [
            'rows' => $rows,
            'used' => Db::all("SELECT p.id, p.name, u.symbol unit, -sum(m.qty) qty, -sum(m.value) value FROM stock_moves m JOIN productions r ON r.id=m.source_id JOIN products p ON p.id=m.product_id LEFT JOIN units u ON u.id=p.unit_id WHERE m.company_id=? AND r.company_id=m.company_id AND m.kind='production' AND m.qty<0 AND r.status='approved' AND r.date BETWEEN ? AND ? GROUP BY p.id ORDER BY value DESC", $co, $from, $to),
            'expiring' => Db::all("SELECT r.id, r.number, r.batch_no, r.expiry_date, r.date, r.qty, p.name, u.symbol unit FROM productions r JOIN products p ON p.id=r.product_id LEFT JOIN units u ON u.id=p.unit_id WHERE r.company_id=? AND r.status='approved' AND r.expiry_date IS NOT NULL AND r.expiry_date<=? ORDER BY r.expiry_date DESC LIMIT 200", $co, NepaliDate::addDays(NepaliDate::today(), 90)),
        ];
    }
}
