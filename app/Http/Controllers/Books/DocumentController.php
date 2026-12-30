<?php

namespace App\Http\Controllers\Books;

use App\Exceptions\Bad;
use App\Http\Controllers\Controller;
use App\Services\Companies;
use App\Services\Documents;
use App\Services\Lists;
use App\Services\Payments;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Data;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** Quotations, orders, invoices, bills, expenses, credit notes and debit notes. */
class DocumentController extends Controller
{
    private const SALES = "('quotation','sales_order','invoice','credit_note')";

    public function __construct(private readonly Documents $documents) {}

    // ---------- screens

    public function list(Request $request, Ctx $ctx, string $type): Page
    {
        return Inertia::render('papers/PaperList', ['type' => $type, 'list' => fn () => $this->index($request, $ctx, $type)]);
    }

    public function approvals(Request $request, Ctx $ctx): Page
    {
        return Inertia::render('papers/Approvals', ['list' => fn () => $this->find($request->duplicate(['status' => 'draft', 'limit' => 200]), $ctx)]);
    }

    public function view(Ctx $ctx, FileController $files, int $id): Page
    {
        return Inertia::render('papers/PaperView', ['paper' => fn () => $this->show($ctx, $id), 'files' => fn () => $ctx->can('books.read') ? $files->rows($ctx, $id) : []]);
    }

    /** A new paper, maybe made from a quotation (?from=) or against a bill (?against=). */
    public function create(Request $request, Ctx $ctx, Lists $lists, string $type): Page
    {
        $source = $request->integer('from') ?: $request->integer('against');

        return $this->editor($ctx, $lists, $type, $source ? $this->show($ctx, $source) : null, false);
    }

    public function edit(Ctx $ctx, Lists $lists, int $id): Page
    {
        $paper = $this->show($ctx, $id);

        return $this->editor($ctx, $lists, $paper['type'], $paper, true);
    }

    private function editor(Ctx $ctx, Lists $lists, string $type, ?array $source, bool $editing): Page
    {
        $this->seeType($ctx, $type);
        $D = Documents::TYPES[$type];
        $all = fn (string $table, array $q = []) => fn () => $lists->all($ctx, $table, $q);
        $common = ['type' => $type, 'source' => $source, 'editing' => $editing];
        if (isset($D['against'])) {
            return Inertia::render('papers/NoteEdit', $common + ['bills' => fn () => array_merge(...array_map(fn ($t) => $this->find(new Request(['type' => $t, 'status' => 'approved', 'limit' => 200]), $ctx)['rows'], $D['against']))]);
        }

        return Inertia::render('papers/PaperEdit', $common + [
            'contacts' => $all('contacts', ['active' => 1] + ($D['side'] === 'sales' ? [] : ['kind' => 'supplier'])), 'products' => $all('products', ['active' => 1]),
            'units' => $all('units'), 'warehouses' => $all('warehouses'), 'accounts' => $all('accounts', ['active' => 1]),
        ]);
    }

    // ---------- reading

    private function seeType(Ctx $ctx, string $type): void
    {
        if (Documents::TYPES[$type]['side'] !== 'sales') {
            $this->allow('books.read');
        }
    }

    /** A paper of this company that the person may see. */
    private function own(Ctx $ctx, int $id): array
    {
        $d = Db::own('documents', $id, $ctx->co, 'That paper');
        $this->seeType($ctx, $d['type']);

        return $d;
    }

    public function index(Request $request, Ctx $ctx, ?string $type = null): array
    {
        if ($type ??= $request->query('type')) {
            isset(Documents::TYPES[$type]) ? $this->seeType($ctx, $type) : throw new Bad('Check type');
            $request = $request->duplicate(['type' => $type] + $request->query());
        }

        return $this->find($request, $ctx);
    }

    public function find(Request $request, Ctx $ctx): array
    {
        $q = $request->query();
        $where = ['d.company_id=?'];
        $values = [$ctx->co];
        $add = function (string $sql, ...$v) use (&$where, &$values) {
            $where[] = $sql;
            array_push($values, ...$v);
        };
        $tab = $q['tab'] ?? null; // the tabs of the screen are ready-made filters
        $status = $q['status'] ?? $tab;
        if (isset($q['type'])) {
            $add('d.type=?', $q['type']);
        } elseif (! $ctx->can('books.read')) {
            $add('d.type IN '.self::SALES);
        }
        if (in_array($status, ['draft', 'approved', 'converted', 'void'], true)) {
            $add('d.status=?', $status);
        }
        if (! empty($q['unpaid']) || $tab === 'unpaid') {
            $add("d.status='approved' AND v.due>0 AND d.type IN ('invoice','bill','expense')");
        }
        if (! empty($q['overdue']) || $tab === 'overdue') {
            $add("d.status='approved' AND v.due>0 AND d.due_date<?", $this->today());
        }
        if (! empty($q['contact_id'])) {
            $add('d.contact_id=?', $request->integer('contact_id'));
        }
        if (! empty($q['q'])) {
            $like = $this->like($q['q']);
            $add("(d.number LIKE ? ESCAPE '\\' OR d.reference LIKE ? ESCAPE '\\' OR c.name LIKE ? ESCAPE '\\')", $like, $like, $like);
        }
        if ($from = $this->day($q['from'] ?? null)) {
            $add('d.date>=?', $from);
        }
        if ($to = $this->day($q['to'] ?? null)) {
            $add('d.date<=?', $to);
        }
        $sql = 'FROM documents d JOIN doc_due v ON v.id=d.id LEFT JOIN contacts c ON c.id=d.contact_id WHERE '.implode(' AND ', $where);

        return [
            'rows' => Db::all("SELECT d.id, d.type, d.number, d.status, d.date, d.due_date, d.reference, d.total, d.payable, d.contact_id, c.name contact, v.due $sql ORDER BY d.status='draft' DESC, d.date DESC, d.id DESC LIMIT ? OFFSET ?", ...$values, ...$this->page($request)),
            ...Db::one("SELECT count(*) total, coalesce(sum(CASE WHEN d.status='approved' THEN d.total END),0) amount, coalesce(sum(CASE WHEN d.status='approved' THEN v.due END),0) due $sql", ...$values),
        ];
    }

    public function show(Ctx $ctx, int $id): array
    {
        $d = $this->documents->get($ctx->co, $this->own($ctx, $id)['id']);
        if (! $ctx->can('books.read')) {
            $d['journal'] = [];
            $d['lines'] = array_map(fn ($l) => array_diff_key($l, ['cost' => 1]), $d['lines']);
        }

        return $d;
    }

    // ---------- writing

    private function read(string $type, Request $request): array
    {
        $common = ['date' => Field::date(), 'notes' => Field::text(2000), 'reference' => Field::text(80)];
        if (isset(Documents::TYPES[$type]['against'])) {
            return Input::check($request->all(), $common + ['ref_doc_id' => Field::id(), 'reason' => Field::need('A reason', 300), 'restock' => Field::flag()->default(true), 'lines' => Field::rows(['ref_line_id' => Field::id(), 'qty' => Field::whole(0, 10_000_000_000)])]);
        }

        return Input::check($request->all(), $common + [
            'contact_id' => Field::id(), 'due_date' => Field::date()->optional(), 'warehouse_id' => Field::id()->optional(), 'inclusive' => Field::flag()->default(false), 'discount' => Field::money()->default(0),
            'tds_bp' => Field::oneOf(array_column(Data::get('tax')['tds_rates'], 'bp'), 'Pick a TDS rate from the list')->default(0), 'is_import' => Field::flag()->default(false), 'is_export' => Field::flag()->default(false), 'trade_country' => Field::text(60), 'customs_no' => Field::text(60), 'customs_date' => Field::date()->optional(), 'from_doc_id' => Field::id()->optional(),
            'lines' => Field::rows(['product_id' => Field::id()->optional(), 'account_id' => Field::id()->optional(), 'description' => Field::text(300), 'unit' => Field::text(12), 'qty' => Field::qty(), 'rate' => Field::money(0, 1_000_000_000_000), 'disc_bp' => Field::whole(0, 10000)->default(0), 'tax' => Field::vat()->default('V13')], 1, 300, 'Add at least one line'),
            'cost_split' => Field::oneOf(['value', 'qty'])->default('value'), 'costs' => Field::rows(['name' => Field::need('The name of the additional cost', 60), 'account_id' => Field::id()->optional(), 'amount' => Field::money(1)], 0, 30)->default([]),
            'pay' => Field::group(['account_id' => Field::id(), 'method' => Field::oneOf(Payments::METHODS), 'cheque_no' => Field::text(40)])->optional(),
        ]);
    }

    private function mayWrite(string $type): void
    {
        $this->allow(Documents::TYPES[$type]['side'] === 'sales' ? 'sales.write' : 'purchase.write');
    }

    public function store(Request $request, Ctx $ctx, Companies $companies, string $type): Response
    {
        $this->mayWrite($type);
        if (! Documents::TYPES[$type]['posts']) {
            $companies->require($ctx->co, 'orders');
        }
        $b = $this->read($type, $request);
        if (! $ctx->can('accounting.write')) {
            $b['pay'] = null;
        }
        $id = $this->documents->save($ctx, $type, $b, approve: $request->boolean('approve') && $ctx->can('approve'));

        return $this->done(['id' => $id], "/paper/$id", 201);
    }

    public function update(Request $request, Ctx $ctx, int $id): Response
    {
        $type = $this->own($ctx, $id)['type'];
        $this->mayWrite($type);
        $this->documents->save($ctx, $type, $this->read($type, $request), $id, $request->boolean('approve') && $ctx->can('approve'));

        return $this->done(['id' => $id], "/paper/$id");
    }

    public function approve(Ctx $ctx, int $id): Response
    {
        $this->allow('approve');

        return $this->done(['id' => $this->documents->approve($ctx, $this->own($ctx, $id)['id'])]);
    }

    public function void(Request $request, Ctx $ctx, int $id): Response
    {
        $this->allow('approve');
        $this->documents->void($ctx, $this->own($ctx, $id)['id'], $this->reason($request));

        return $this->done();
    }

    public function destroy(Ctx $ctx, int $id): Response
    {
        $type = $this->own($ctx, $id)['type'];
        $this->mayWrite($type);
        $this->documents->deleteDraft($ctx, $id);

        return $this->done(to: "/papers/$type");
    }

    /** Counts a print, so that a second copy of an invoice says that it is one. */
    public function printed(Ctx $ctx, int $id): Response
    {
        $d = $this->own($ctx, $id);
        $n = $d['print_count'] + 1;
        Db::run('UPDATE documents SET print_count=?, printed_at=?, printed_by=? WHERE id=?', $n, Clock::ms(), $ctx->uid, $id);
        Db::audit($ctx, 'Printed', ($d['number'] ?? 'draft')." (copy $n)");

        return $this->done(['print_count' => $n]);
    }
}
