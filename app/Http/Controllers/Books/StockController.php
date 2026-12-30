<?php

namespace App\Http\Controllers\Books;

use App\Exceptions\Bad;
use App\Http\Controllers\Controller;
use App\Services\Companies;
use App\Services\Lists;
use App\Services\Stock;
use App\Support\Barcode;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** Stock adjustments, warehouse transfers and barcode labels. */
class StockController extends Controller
{
    public function __construct(private readonly Stock $stock) {}

    public function list(Request $request, Ctx $ctx, string $kind): Page
    {
        return Inertia::render('lists/StockVouchers', ['kind' => $kind, 'list' => fn () => $this->index($request->duplicate(['kind' => $kind] + $request->query()), $ctx)]);
    }

    public function create(Ctx $ctx, Lists $lists, string $kind): Page
    {
        return Inertia::render('lists/StockNew', ['kind' => $kind, 'products' => fn () => $lists->all($ctx, 'products', ['active' => 1]), 'warehouses' => fn () => $lists->all($ctx, 'warehouses')]);
    }

    public function labels(Ctx $ctx, Lists $lists): Page
    {
        return Inertia::render('making/Labels', ['products' => fn () => $lists->all($ctx, 'products', ['active' => 1])]);
    }

    public function index(Request $request, Ctx $ctx): array
    {
        $this->allow('books.read');
        $which = $request->query('kind') === 'transfer' ? "kind='transfer'" : "kind<>'transfer'";
        $moves = "FROM stock_moves m WHERE m.company_id=v.company_id AND m.source_id=v.id AND m.kind=v.kind AND (v.kind<>'transfer' OR m.qty>0)";

        return [
            'rows' => Db::all("SELECT v.*, u.name user, (SELECT count(*) $moves) items, (SELECT sum(value) $moves) value FROM stock_vouchers v LEFT JOIN users u ON u.id=v.created_by WHERE company_id=? AND $which ORDER BY date DESC, id DESC LIMIT ? OFFSET ?", $ctx->co, ...$this->page($request)),
            'total' => Db::one("SELECT count(*) n FROM stock_vouchers WHERE company_id=? AND $which", $ctx->co)['n'],
        ];
    }

    public function adjust(Request $request, Ctx $ctx): Response
    {
        $this->allow('inventory.write');
        $b = Input::check($request->all(), ['date' => Field::date(), 'reason' => Field::need('A reason', 300), 'lines' => Field::rows(['product_id' => Field::id(), 'warehouse_id' => Field::id(), 'qty' => Field::whole(-10_000_000_000, 10_000_000_000, 'Enter a quantity'), 'rate' => Field::money()->optional()], 1, 300, 'Add at least one item')]);
        foreach ($b['lines'] as $i => $l) {
            if ($l['qty'] === 0) {
                throw new Bad('Line '.($i + 1).': Quantity cannot be zero');
            }
        }
        Db::tx(function () use ($ctx, $b) {
            $this->stock->adjust($ctx, ['kind' => 'adjustment'] + $b);
            Db::audit($ctx, 'Stock adjusted', $b['reason']);
        });

        return $this->done(to: '/stock/adjustment', status: 201);
    }

    public function transfer(Request $request, Ctx $ctx, Companies $companies): Response
    {
        $this->allow('inventory.write');
        $companies->require($ctx->co, 'warehouses');
        $b = Input::check($request->all(), ['date' => Field::date(), 'from_id' => Field::id(), 'to_id' => Field::id(), 'reason' => Field::text(300)->default(''), 'lines' => Field::rows(['product_id' => Field::id(), 'qty' => Field::qty()], 1, 300, 'Add at least one item')]);
        Db::tx(function () use ($ctx, $b) {
            $this->stock->transfer($ctx, $b);
            Db::audit($ctx, 'Stock transferred', $b['reason']);
        });

        return $this->done(to: '/stock/transfer', status: 201);
    }

    /** Makes a shop barcode for every item without one. */
    public function fillBarcodes(Ctx $ctx): Response
    {
        $this->allow('inventory.write');
        $rows = Db::all('SELECT id FROM products WHERE company_id=? AND barcode IS NULL AND active=1', $ctx->co);
        Db::tx(function () use ($rows, $ctx) {
            foreach ($rows as $p) {
                Db::update('products', $p['id'], ['barcode' => Barcode::shop($p['id'])], $ctx->co);
            }
        });
        if ($rows) {
            Db::audit($ctx, 'Barcodes made', count($rows).' items');
        }

        return $this->done(['count' => count($rows)]);
    }
}
