<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Support\Calc;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;

/** Stock is counted all the time at moving weighted-average cost, per item across all warehouses. */
class Stock
{
    public function __construct(private readonly Ledger $ledger) {}

    /** @return array{qty: int, value: int} */
    public function onHand(int $co, int $product, ?int $warehouse = null): array
    {
        return Db::one('SELECT coalesce(sum(qty),0) qty, coalesce(sum(value),0) value FROM stock_moves WHERE company_id=? AND product_id=? AND (? IS NULL OR warehouse_id=?)', $co, $product, $warehouse, $warehouse);
    }

    /** What a quantity costs at today's average; nothing when there is none. */
    public function worth(int $co, int $product, int $qty): int
    {
        $s = $this->onHand($co, $product);

        return $s['qty'] > 0 ? Calc::mulDiv($s['value'], $qty, $s['qty']) : 0;
    }

    public function in(Ctx $ctx, array $move): int
    {
        Db::insert('stock_moves', ['company_id' => $ctx->co] + $move);

        return $move['value'];
    }

    /** Removes stock at current average cost and returns that cost. Refuses to go below zero. */
    public function out(Ctx $ctx, array $move): int
    {
        $here = $this->onHand($ctx->co, $move['product_id'], $move['warehouse_id'])['qty'];
        if ($here < $move['qty']) {
            $name = Db::one('SELECT name FROM products WHERE id=? AND company_id=?', $move['product_id'], $ctx->co)['name'];
            throw new Bad("Not enough stock of $name: ".Calc::show($here / 1000).' in this warehouse, '.Calc::show($move['qty'] / 1000).' needed');
        }
        $all = $this->onHand($ctx->co, $move['product_id']);
        $value = $move['qty'] === $all['qty'] ? $all['value'] : Calc::mulDiv($all['value'], $move['qty'], $all['qty']);
        Db::insert('stock_moves', ['company_id' => $ctx->co, 'qty' => -$move['qty'], 'value' => -$value] + $move);

        return $value;
    }

    private function voucher(Ctx $ctx, string $kind, string $number, string $date, string $reason): int
    {
        return Db::insert('stock_vouchers', ['company_id' => $ctx->co, 'kind' => $kind, 'number' => $number, 'date' => $date, 'reason' => $reason, 'created_by' => $ctx->uid, 'created_at' => Clock::ms()]);
    }

    /** @param array $b kind ('opening' or 'adjustment'), date, reason, lines of product_id, warehouse_id, qty (signed) and rate */
    public function adjust(Ctx $ctx, array $b): int
    {
        return Db::tx(function () use ($ctx, $b) {
            $this->ledger->assertOpen($ctx->co, $b['date']);
            $number = $this->ledger->nextNumber($ctx->co, 'adjustment', $b['date']);
            $id = $this->voucher($ctx, $b['kind'], $number, $b['date'], $b['reason']);
            $total = 0;
            foreach ($b['lines'] as $l) {
                $p = Db::own('products', $l['product_id'], $ctx->co, 'Product');
                Db::own('warehouses', $l['warehouse_id'], $ctx->co, 'Warehouse');
                if (! $p['track_stock']) {
                    throw new Bad("{$p['name']} does not track stock");
                }
                $move = ['product_id' => $p['id'], 'warehouse_id' => $l['warehouse_id'], 'date' => $b['date'], 'kind' => $b['kind'], 'source_id' => $id, 'number' => $number, 'note' => $b['reason']];
                if ($l['qty'] > 0) {
                    $now = $this->onHand($ctx->co, $p['id']);
                    $value = match (true) {
                        isset($l['rate']) => Calc::mulDiv($l['qty'], $l['rate'], 1000),
                        $now['qty'] !== 0 => Calc::mulDiv($now['value'], $l['qty'], $now['qty']),
                        default => Calc::mulDiv($l['qty'], $p['purchase_rate'], 1000),
                    };
                    $total += $this->in($ctx, $move + ['qty' => $l['qty'], 'value' => $value]);
                } elseif ($l['qty'] < 0) {
                    $total -= $this->out($ctx, $move + ['qty' => -$l['qty']]);
                }
            }
            $opening = $b['kind'] === 'opening';
            $this->book($ctx, $total, $b['date'], $number, $id, $opening ? 'Opening stock' : "Stock adjustment: {$b['reason']}", $opening ? 'opening_equity' : 'stock_adjust');

            return $id;
        });
    }

    private function book(Ctx $ctx, int $total, string $date, string $number, int $id, string $narration, string $against): void
    {
        if ($total) {
            $this->ledger->post($ctx, ['date' => $date, 'kind' => 'adjustment', 'number' => $number, 'source_id' => $id, 'narration' => $narration, 'lines' => [
                ['account_id' => $this->ledger->sys($ctx->co, 'inventory'), 'debit' => $total],
                ['account_id' => $this->ledger->sys($ctx->co, $against), 'credit' => $total],
            ]]);
        }
    }

    /** Opening stock of every item. */
    public function opening(int $co): array
    {
        return Db::all("SELECT p.id, p.sku, p.name, p.active, p.purchase_rate, u.symbol unit, coalesce(sum(m.qty),0) qty, coalesce(sum(m.value),0) value, min(m.date) date
            FROM products p LEFT JOIN stock_moves m ON m.product_id=p.id AND m.kind='opening' LEFT JOIN units u ON u.id=p.unit_id WHERE p.company_id=? AND p.track_stock=1 GROUP BY p.id ORDER BY p.name", $co);
    }

    /** Bring each item's opening stock to the given quantity and cost by posting only the difference, so history stays whole. */
    public function setOpening(Ctx $ctx, string $date, array $lines): void
    {
        Db::tx(function () use ($ctx, $date, $lines) {
            $this->ledger->assertOpen($ctx->co, $date);
            $now = array_column($this->opening($ctx->co), null, 'id');
            $warehouse = Db::one('SELECT id FROM warehouses WHERE company_id=? ORDER BY id LIMIT 1', $ctx->co)['id'];
            $number = $this->ledger->nextNumber($ctx->co, 'adjustment', $date);
            $id = $this->voucher($ctx, 'opening', $number, $date, 'Opening stock');
            $total = $moved = 0;
            foreach ($lines as $l) {
                $p = $now[$l['product_id']] ?? throw new Bad('Product was not found', 404);
                $qty = $l['qty'] - $p['qty'];
                $value = Calc::mulDiv($l['qty'], $l['rate'], 1000) - $p['value'];
                if (! $qty && ! $value) {
                    continue;
                }
                Db::insert('stock_moves', ['company_id' => $ctx->co, 'product_id' => $p['id'], 'warehouse_id' => $warehouse, 'date' => $date, 'qty' => $qty, 'value' => $value, 'kind' => 'opening', 'source_id' => $id, 'number' => $number, 'note' => 'Opening stock']);
                $all = $this->onHand($ctx->co, $p['id']);
                if ($this->onHand($ctx->co, $p['id'], $warehouse)['qty'] < 0 || $all['value'] < 0 || (! $all['qty'] && $all['value'])) {
                    throw new Bad("{$p['name']}: some of this opening stock is already used, so it cannot be lowered that far. Use a stock adjustment instead");
                }
                $total += $value;
                $moved++;
            }
            if (! $moved) {
                throw new Bad('Nothing has changed');
            }
            $this->book($ctx, $total, $date, $number, $id, 'Opening stock', 'opening_equity');
        });
    }

    public function transfer(Ctx $ctx, array $b): int
    {
        return Db::tx(function () use ($ctx, $b) {
            $this->ledger->assertOpen($ctx->co, $b['date']);
            if ($b['from_id'] === $b['to_id']) {
                throw new Bad('Pick two different warehouses');
            }
            Db::own('warehouses', $b['from_id'], $ctx->co, 'Warehouse');
            Db::own('warehouses', $b['to_id'], $ctx->co, 'Warehouse');
            $number = $this->ledger->nextNumber($ctx->co, 'stock_transfer', $b['date']);
            $id = $this->voucher($ctx, 'transfer', $number, $b['date'], $b['reason']);
            foreach ($b['lines'] as $l) {
                $p = Db::own('products', $l['product_id'], $ctx->co, 'Product');
                if (! $p['track_stock']) {
                    throw new Bad("{$p['name']} does not track stock");
                }
                $move = ['product_id' => $p['id'], 'date' => $b['date'], 'kind' => 'transfer', 'source_id' => $id, 'number' => $number, 'note' => $b['reason'], 'qty' => $l['qty']];
                $value = $this->out($ctx, $move + ['warehouse_id' => $b['from_id']]);
                $this->in($ctx, $move + ['warehouse_id' => $b['to_id'], 'value' => $value]);
            }

            return $id;
        });
    }

    /** Closing position per item, rebuilt from the stock history. */
    public function at(int $co, string $to, ?int $warehouse = null): array
    {
        return Db::all('SELECT p.id, p.sku, p.name, p.reorder_level, p.sale_rate, c.name category, u.symbol unit, coalesce(sum(m.qty),0) qty, coalesce(sum(m.value),0) value
            FROM products p LEFT JOIN stock_moves m ON m.product_id=p.id AND m.date<=? AND (? IS NULL OR m.warehouse_id=?) LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN units u ON u.id=p.unit_id
            WHERE p.company_id=? AND p.track_stock=1 GROUP BY p.id ORDER BY p.name', $to, $warehouse, $warehouse, $co);
    }

    /** Items at or below their warning level. */
    public function low(int $co, string $to): array
    {
        return array_values(array_filter($this->at($co, $to), fn ($p) => $p['reorder_level'] && $p['qty'] <= $p['reorder_level']));
    }
}
