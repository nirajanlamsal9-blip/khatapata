<?php

namespace App\Http\Controllers\Books;

use App\Exceptions\Bad;
use App\Http\Controllers\Controller;
use App\Services\Companies;
use App\Services\Lists;
use App\Services\Stock;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** Contacts, items, units, accounts, employees, deals, tasks and the other simple lists. */
class ListController extends Controller
{
    public function __construct(private readonly Lists $lists, private readonly Companies $companies) {}

    // ---------- screens

    public function screen(Request $request, Ctx $ctx): Page
    {
        $name = $request->route('name');
        $kind = $request->route('kind');

        return Inertia::render('lists/ListPage', ['name' => $name, 'kind' => $kind, 'list' => fn () => $this->seen($ctx, Lists::NAMES[$name])
            ?? $this->lists->find($ctx, Lists::NAMES[$name], [...$request->query(), 'kind' => ['customers' => 'customer', 'suppliers' => 'supplier', 'leads' => 'lead'][$kind] ?? null, 'all' => $name === 'accounts'])]);
    }

    public function contact(Ctx $ctx, DocumentController $documents, PaymentController $payments, int $id): Page
    {
        $contact = Db::own('contacts', $id, $ctx->co, 'Contact');
        $of = fn () => new Request(['contact_id' => $id, 'limit' => 100]);

        return Inertia::render('lists/ContactView', [
            'contact' => $contact,
            'papers' => fn () => $documents->find($of(), $ctx),
            'payments' => fn () => $ctx->can('books.read') ? $payments->find($of(), $ctx) : null,
            'balance' => fn () => $ctx->can('books.read') ? collect($this->lists->all($ctx, 'contacts', ['q' => $contact['name']])['rows'])->firstWhere('id', $id) : null,
        ]);
    }

    public function variantsScreen(Ctx $ctx): Page
    {
        return Inertia::render('lists/Variants', ['categories' => fn () => $this->lists->all($ctx, 'categories'), 'units' => fn () => $this->lists->all($ctx, 'units')]);
    }

    // ---------- one list

    /** Stops people who may not see a list; null means go on. */
    private function seen(Ctx $ctx, string $table): null
    {
        $read = $this->lists->define($table)['read'] ?? null;
        if ($read) {
            $this->allow($read);
        }

        return null;
    }

    public function index(Request $request, Ctx $ctx, string $name): array
    {
        return $this->seen($ctx, Lists::NAMES[$name]) ?? $this->lists->find($ctx, Lists::NAMES[$name], $request->query());
    }

    public function show(Ctx $ctx, string $name, int $id): array
    {
        $table = Lists::NAMES[$name];
        $this->seen($ctx, $table);
        $row = Db::own($table, $id, $ctx->co, $this->lists->define($table)['name']);

        return $table === 'products' ? $this->lists->hideCost($ctx, $row) : $row;
    }

    /** Turns the database's own refusals into words. */
    private function friendly(Closure $work, bool $deleting = false): mixed
    {
        try {
            return $work();
        } catch (QueryException $e) {
            $why = $e->getPrevious()?->getMessage() ?? '';
            throw match (true) {
                str_contains($why, 'UNIQUE') => new Bad(preg_match('/sku|code/', $why) ? 'That code is already used' : 'That name is already used', 409),
                str_contains($why, 'FOREIGN KEY') => new Bad($deleting ? 'This is in use, so it cannot be deleted. You can mark it inactive instead' : 'One of the choices no longer exists. Reload and pick again', 409),
                default => $e,
            };
        }
    }

    private function read(string $table, array $data): array
    {
        $b = Input::check($data, $this->lists->define($table)['fields']);
        if ($table === 'accounts' && ! $this->lists->groupFits($b)) {
            throw new Bad('That group does not fit the account type');
        }

        return $b;
    }

    public function store(Request $request, Ctx $ctx, Stock $stock, string $name): Response
    {
        $table = Lists::NAMES[$name];
        $L = $this->lists->define($table);
        $this->allow($L['cap']);
        $co = $ctx->co;
        $data = $request->all();
        match ($table) {
            'deals', 'tasks' => $this->companies->require($co, 'crm'),
            'employees' => $this->companies->require($co, 'payroll'),
            'warehouses' => Db::one('SELECT 1 x FROM warehouses WHERE company_id=?', $co) ? $this->companies->require($co, 'warehouses') : null,
            default => null,
        };
        if ($table === 'accounts' && empty($data['code'])) {
            $data['code'] = $this->lists->nextCode($co, $data['type'] ?? null, $data['subtype'] ?? null);
        }
        $b = $this->read($table, $data);
        $id = $this->friendly(fn () => Db::tx(function () use ($ctx, $table, $L, $b, $data, $stock) {
            $made = in_array($table, ['deals', 'tasks'], true) ? ['created_at' => Clock::ms()] : [];
            $id = $L['model']::create([...Input::row($b), 'company_id' => $ctx->co, ...$made])->id;
            if ($table === 'products' && ! empty($data['opening']['qty'])) {
                $o = Input::check($data['opening'], ['qty' => Field::qty(), 'rate' => Field::money(), 'date' => Field::date(), 'warehouse_id' => Field::id()]);
                $stock->adjust($ctx, ['kind' => 'opening', 'date' => $o['date'], 'reason' => 'Opening stock', 'lines' => [['product_id' => $id, 'warehouse_id' => $o['warehouse_id'], 'qty' => $o['qty'], 'rate' => $o['rate']]]]);
            }
            Db::audit($ctx, "{$L['name']} added", $b['name'] ?? $b['title']);

            return $id;
        }));

        return $this->done(['id' => $id], status: 201);
    }

    public function update(Request $request, Ctx $ctx, string $name, int $id): Response
    {
        $table = Lists::NAMES[$name];
        $L = $this->lists->define($table);
        $this->allow($L['cap']);
        $old = Db::own($table, $id, $ctx->co, $L['name']);
        $b = $this->read($table, $request->all());
        if ($table === 'accounts') {
            $moved = $b['type'] !== $old['type'] || $b['subtype'] !== $old['subtype'];
            if ($old['system_key'] && ($moved || ! $b['active'])) {
                throw new Bad('This account is used by the app. You can rename it, but not move or switch it off');
            }
            if ($moved && Db::one('SELECT 1 x FROM journal_lines WHERE account_id=? LIMIT 1', $id)) {
                throw new Bad('This account has entries, so its group cannot change');
            }
        }
        if ($table === 'products' && (int) $b['track_stock'] !== $old['track_stock'] && Db::one('SELECT 1 x FROM stock_moves WHERE product_id=? LIMIT 1', $id)) {
            throw new Bad('This item already has stock history, so tracking cannot be switched');
        }
        $this->friendly(fn () => $L['model']::ofCompany($ctx->co)->findOrFail($id)->update(Input::row($b)));
        Db::audit($ctx, "{$L['name']} changed", $b['name'] ?? $b['title']);

        return $this->done(['id' => $id]);
    }

    public function destroy(Ctx $ctx, string $name, int $id): Response
    {
        $table = Lists::NAMES[$name];
        $L = $this->lists->define($table);
        $this->allow($L['cap']);
        $old = Db::own($table, $id, $ctx->co, $L['name']);
        if (! empty($old['system_key'])) {
            throw new Bad('This account is used by the app and cannot be deleted');
        }
        $this->friendly(fn () => $L['model']::ofCompany($ctx->co)->findOrFail($id)->delete(), deleting: true);
        Db::audit($ctx, "{$L['name']} deleted", $old['name'] ?? $old['title']);

        return $this->done();
    }

    // ---------- many at once

    /** Contacts or items from a file. One bad row, and nothing is saved. */
    public function import(Request $request, Ctx $ctx, string $what): Response
    {
        $this->allow('admin');
        $this->companies->require($ctx->co, 'imports');
        $rows = $request->input('rows');
        if (! is_array($rows) || ! $rows) {
            throw new Bad('The file has no rows');
        }
        if (count($rows) > 2000) {
            throw new Bad('Import up to 2,000 rows at a time');
        }
        $L = $this->lists->define($what);
        Db::tx(function () use ($rows, $ctx, $what, $L) {
            foreach (array_values($rows) as $i => $row) {
                try {
                    $this->friendly(fn () => $L['model']::create([...Input::row($this->read($what, (array) $row)), 'company_id' => $ctx->co]));
                } catch (Bad $e) {
                    throw new Bad('Row '.($i + 2).": {$e->getMessage()}. Nothing was imported");
                }
            }
        });
        Db::audit($ctx, "{$L['name']}s imported", count($rows).' rows');

        return $this->done(['count' => count($rows)]);
    }

    /** One item for each size, colour or weight. */
    public function variants(Request $request, Ctx $ctx): Response
    {
        $this->allow('inventory.write');
        $this->companies->require($ctx->co, 'warehouses');
        $L = $this->lists->define('products');
        $b = Input::check($request->all(), ['base' => Field::group($L['fields']), 'options' => Field::rows(['name' => Field::need('Attribute', 40), 'values' => Field::many(min: 1)], 1, 3)]);
        $sets = [[]];
        foreach ($b['options'] as $option) {
            $sets = array_merge(...array_map(fn ($set) => array_map(fn ($value) => [...$set, Input::check(['value' => $value], ['value' => Field::need('Value', 40)])['value']], $option['values']), $sets));
        }
        if (count($sets) > 100) {
            throw new Bad('That makes more than 100 items. Use fewer values');
        }
        $this->friendly(fn () => Db::tx(function () use ($sets, $b, $ctx, $L) {
            foreach ($sets as $i => $set) {
                $L['model']::create([...Input::row($b['base']), 'barcode' => null, 'name' => "{$b['base']['name']} - ".implode(' / ', $set), 'sku' => "{$b['base']['sku']}-".($i + 1), 'variant_group' => $b['base']['name'], 'company_id' => $ctx->co]);
            }
        }));
        Db::audit($ctx, 'Variants created', "{$b['base']['name']}: ".count($sets));

        return $this->done(['count' => count($sets)], '/inventory/products', 201);
    }
}
