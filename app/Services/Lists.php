<?php

namespace App\Services;

use App\Models;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\Field;
use Illuminate\Database\Eloquent\Builder;

/** Customers, items, units and the other simple lists. They share one set of rules, written down in define(). */
class Lists
{
    /** Which groups fit which type of account. */
    private const SUBTYPES = ['asset' => ['cash', 'bank', 'current_asset', 'fixed_asset'], 'liability' => ['tax', 'current_liability', 'loan'], 'equity' => ['equity'], 'income' => ['income', 'other_income'], 'expense' => ['cogs', 'expense', 'depreciation', 'finance', 'income_tax']];

    private const HIDDEN = ['income', 'expense', 'equity']; // accounts that show profit

    /** The word in the address => the table */
    public const NAMES = ['contacts' => 'contacts', 'contact-groups' => 'contact_groups', 'categories' => 'categories', 'units' => 'units', 'warehouses' => 'warehouses', 'products' => 'products', 'employees' => 'employees', 'accounts' => 'accounts', 'deals' => 'deals', 'tasks' => 'tasks'];

    public function __construct(private readonly Stock $stock, private readonly Reports $reports, private readonly Ledger $ledger) {}

    /**
     * What one list is: its model, name, the right to change it (cap) and to see it (read), its order, the columns
     * a search looks in, the columns that can be filtered, and its fields.
     */
    public function define(string $table): array
    {
        $name = fn (int $max = 80) => ['name' => Field::need('Name', $max)];
        $yes = fn () => Field::flag()->default(true);

        return match ($table) {
            'contacts' => ['model' => Models\Contact::class, 'name' => 'Contact', 'cap' => 'crm.write', 'order' => 'name', 'search' => ['name', 'pan', 'phone', 'email'], 'filter' => ['group_id'], 'fields' => [
                'kind' => Field::oneOf(['customer', 'supplier', 'both', 'lead']), ...$name(160), 'pan' => Field::pan(), 'phone' => Field::text(40), 'email' => Field::text(200), 'address' => Field::text(300), 'group_id' => Field::id()->optional(),
                'credit_days' => Field::whole(0, 3650)->default(0), 'credit_limit' => Field::money()->default(0), 'notes' => Field::text(2000), 'active' => $yes(),
            ]],
            'contact_groups' => ['model' => Models\ContactGroup::class, 'name' => 'Contact group', 'cap' => 'crm.write', 'order' => 'name', 'search' => ['name'], 'fields' => $name()],
            'categories' => ['model' => Models\Category::class, 'name' => 'Category', 'cap' => 'inventory.write', 'order' => 'name', 'search' => ['name'], 'fields' => $name()],
            'units' => ['model' => Models\Unit::class, 'name' => 'Unit', 'cap' => 'inventory.write', 'order' => 'name', 'search' => ['name', 'symbol'], 'fields' => [...$name(40), 'symbol' => Field::need('Short form', 12)]],
            'warehouses' => ['model' => Models\Warehouse::class, 'name' => 'Warehouse', 'cap' => 'inventory.write', 'order' => 'id', 'search' => ['name'], 'fields' => [...$name(), 'address' => Field::text(300)]],
            'products' => ['model' => Models\Product::class, 'name' => 'Item', 'cap' => 'inventory.write', 'order' => 'name', 'search' => ['name', 'sku', 'hs_code', 'barcode'], 'filter' => ['category_id'], 'fields' => [
                'barcode' => Field::text(40), 'sku' => Field::need('Item code', 60), ...$name(160), 'hs_code' => Field::text(20), 'track_stock' => $yes(), 'category_id' => Field::id()->optional(), 'unit_id' => Field::id()->optional(),
                'sale_rate' => Field::money()->default(0), 'purchase_rate' => Field::money()->default(0), 'tax' => Field::vat()->default('V13'), 'reorder_level' => Field::whole(0, 10_000_000_000)->default(0), 'variant_group' => Field::text(160), 'active' => $yes(),
            ]],
            // salaries are private, so looking needs the same right as writing
            'employees' => ['model' => Models\Employee::class, 'name' => 'Employee', 'cap' => 'accounting.write', 'read' => 'accounting.write', 'order' => 'active DESC, name', 'search' => ['name', 'post', 'phone', 'pan'], 'fields' => [
                ...$name(120), 'post' => Field::text(80), 'pan' => Field::pan(), 'phone' => Field::text(40), 'join_date' => Field::date()->optional(), 'left_date' => Field::date()->optional(), 'basic' => Field::money(1), 'allowance' => Field::money()->default(0),
                'ssf' => Field::flag()->default(false), 'ssf_no' => Field::text(40), 'bank_name' => Field::text(120), 'bank_account' => Field::text(60), 'leave_days' => Field::whole(0, 365)->default(0), 'active' => $yes(),
            ]],
            'accounts' => ['model' => Models\Account::class, 'name' => 'Account', 'cap' => 'accounting.write', 'read' => 'books.read', 'order' => 'code', 'search' => ['name', 'code'], 'filter' => ['subtype', 'type'], 'fields' => [
                'code' => Field::need('Code', 12, '/^[0-9A-Za-z.-]+$/D', 'Use letters, numbers, dots or dashes in the code'), ...$name(120), 'type' => Field::oneOf(array_keys(self::SUBTYPES)), 'subtype' => Field::oneOf(array_merge(...array_values(self::SUBTYPES)), 'That group does not fit the account type'),
                'bank_name' => Field::text(120), 'bank_account' => Field::text(60), 'active' => $yes(),
            ]],
            'deals' => ['model' => Models\Deal::class, 'name' => 'Deal', 'cap' => 'crm.write', 'order' => 'closing_date IS NULL, closing_date, id', 'search' => ['title'], 'filter' => ['stage'], 'fields' => [
                'title' => Field::need('Title', 160), 'contact_id' => Field::id()->optional(), 'stage' => Field::oneOf(['new', 'talking', 'offer', 'won', 'lost'])->default('new'), 'amount' => Field::money()->default(0), 'closing_date' => Field::date()->optional(), 'assignee_id' => Field::id()->optional(), 'notes' => Field::text(2000),
            ]],
            'tasks' => ['model' => Models\Task::class, 'name' => 'Task', 'cap' => 'crm.write', 'order' => "status='done', due_date IS NULL, due_date, id", 'search' => ['title'], 'filter' => ['status'], 'fields' => [
                'title' => Field::need('Title', 200), 'due_date' => Field::date()->optional(), 'status' => Field::oneOf(['open', 'doing', 'done'])->default('open'), 'assignee_id' => Field::id()->optional(), 'notes' => Field::text(2000),
            ]],
        };
    }

    public function groupFits(array $account): bool
    {
        return in_array($account['subtype'], self::SUBTYPES[$account['type']], true);
    }

    /**
     * One list, with stock, balances and what each party owes where the role may see them.
     *
     * @param  array  $q  q, active, kind, all (every row), limit, offset, and the columns named in 'filter'
     * @return array{rows: list<array>, total: int}
     */
    public function find(Ctx $ctx, string $table, array $q = []): array
    {
        $L = $this->define($table);
        $books = $ctx->can('books.read');
        $query = $L['model']::ofCompany($ctx->co);
        if (($text = $q['q'] ?? '') !== '' && is_string($text)) {
            $like = '%'.addcslashes(mb_substr($text, 0, 100), '\\%_').'%';
            $query->where(function (Builder $w) use ($L, $like) {
                foreach ($L['search'] as $column) {
                    $w->orWhereRaw("$column LIKE ? ESCAPE '\\'", [$like]);
                }
            });
        }
        foreach ($L['filter'] ?? [] as $column) {
            if (! empty($q[$column])) {
                $query->where($column, str_ends_with($column, '_id') ? (int) $q[$column] : (string) $q[$column]);
            }
        }
        if ($table === 'contacts') {
            match ($q['kind'] ?? null) {
                'customer', 'supplier' => $query->whereIn('kind', [$q['kind'], 'both']),
                'lead' => $query->where('kind', 'lead'),
                default => null,
            };
        }
        if (! empty($q['active']) && isset($L['fields']['active'])) {
            $query->where('active', 1);
        }
        $total = $query->count();
        [$limit, $offset] = empty($q['all']) ? [min(200, max(1, (int) ($q['limit'] ?? 50))), max(0, (int) ($q['offset'] ?? 0))] : [5000, 0];
        $rows = $query->orderByRaw($L['order'])->limit($limit)->offset($offset)->get()->toArray();

        if ($table === 'products') {
            $stock = array_column($this->stock->at($ctx->co, '9999'), null, 'id');
            $rows = array_map(fn ($r) => $this->hideCost($ctx, [...$r, 'qty' => $stock[$r['id']]['qty'] ?? 0, ...($books ? ['value' => $stock[$r['id']]['value'] ?? 0] : [])]), $rows);
        }
        if ($table === 'contacts' && $books) {
            $balances = fn (string $key) => array_column(Db::all('SELECT contact_id id, sum(debit-credit) b FROM journal_lines WHERE company_id=? AND account_id=? GROUP BY contact_id', $ctx->co, $this->ledger->sys($ctx->co, $key)), 'b', 'id');
            [$ar, $ap] = [$balances('ar'), $balances('ap')];
            $rows = array_map(fn ($r) => [...$r, 'receivable' => $ar[$r['id']] ?? 0, 'payable' => -($ap[$r['id']] ?? 0)], $rows);
        }
        if ($table === 'accounts') {
            $moves = $this->reports->movement($ctx->co, '0000', '9999');
            $rows = array_map(fn ($r) => [...$r, 'balance' => $this->isHidden($ctx, $r['type']) ? null : ($moves[$r['id']]['dr'] ?? 0) - ($moves[$r['id']]['cr'] ?? 0)], $rows);
        }

        return ['rows' => $rows, 'total' => $total];
    }

    /** The whole list, for pickers. Empty when the role may not see it. */
    public function all(Ctx $ctx, string $table, array $q = []): array
    {
        $read = $this->define($table)['read'] ?? null;

        return $read && ! $ctx->can($read) ? ['rows' => [], 'total' => 0] : $this->find($ctx, $table, ['all' => 1] + $q);
    }

    public function hideCost(Ctx $ctx, array $product): array
    {
        return $ctx->can('books.read') ? $product : array_diff_key($product, ['purchase_rate' => 1]);
    }

    /** Income, expense and equity accounts show profit, which the owner may keep to a few. */
    public function isHidden(Ctx $ctx, ?string $type): bool
    {
        return in_array($type, self::HIDDEN, true) && ! in_array('profit', $ctx->reports, true);
    }

    /** The next free code after the accounts of the same group, or of the same type when the group is empty. */
    public function nextCode(int $co, ?string $type, ?string $subtype): string
    {
        if (in_array($subtype, ['cash', 'bank'], true)) {
            return $this->nextCashCode($co, $subtype);
        }
        $all = Db::all('SELECT code, type, subtype FROM accounts WHERE company_id=?', $co);
        $used = array_column($all, 'code');
        $last = fn (array $rows) => max([0, ...array_map(intval(...), array_filter(array_column($rows, 'code'), fn ($c) => preg_match('/^\d{4,5}$/D', $c)))]);
        $same = array_filter($all, fn ($a) => $a['type'] === $type);
        $n = $last(array_filter($same, fn ($a) => $a['subtype'] === $subtype)) ?: $last($same) ?: 9000;
        do {
            $n += 10;
        } while (in_array((string) $n, $used, true));

        return (string) $n;
    }

    /** 1010, 1020 ... for cash and 1110, 1120 ... for banks, so nobody has to invent a code. */
    public function nextCashCode(int $co, ?string $subtype): string
    {
        $used = array_column(Db::all('SELECT code FROM accounts WHERE company_id=?', $co), 'code');
        [$from, $to, $far] = $subtype === 'cash' ? [1010, 1099, 10100] : [1110, 1199, 11100];
        foreach ([...range($from, $to, 10), ...range($from, $to), ...range($far, $far + 5000)] as $n) {
            if (! in_array((string) $n, $used, true)) {
                return (string) $n;
            }
        }

        return '';
    }
}
