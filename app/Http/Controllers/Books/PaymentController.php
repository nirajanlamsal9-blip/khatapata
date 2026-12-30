<?php

namespace App\Http\Controllers\Books;

use App\Exceptions\Bad;
use App\Http\Controllers\Controller;
use App\Services\Lists;
use App\Services\Payments;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** Customer payments, supplier payments and the cheque register. */
class PaymentController extends Controller
{
    private const FROM = 'FROM payments p JOIN contacts c ON c.id=p.contact_id JOIN accounts a ON a.id=p.account_id WHERE ';

    public function __construct(private readonly Payments $payments) {}

    // ---------- screens

    public function list(Request $request, Ctx $ctx, string $type): Page
    {
        return Inertia::render('money/PayList', ['type' => $type, 'unmatched' => $request->boolean('unmatched'), 'list' => fn () => $this->index($request->duplicate(['type' => $type] + $request->query()), $ctx)]);
    }

    public function create(Ctx $ctx, Lists $lists, string $type): Page
    {
        $this->allow('books.read');

        return Inertia::render('money/PayNew', ['type' => $type, 'contacts' => fn () => $lists->all($ctx, 'contacts', ['kind' => $type === 'receipt' ? 'customer' : 'supplier']), 'accounts' => fn () => $lists->all($ctx, 'accounts', ['active' => 1])]);
    }

    public function view(Ctx $ctx, int $id): Page
    {
        return Inertia::render('money/PayView', ['payment' => fn () => $this->show($ctx, $id)]);
    }

    public function chequeScreen(Request $request, Ctx $ctx, Lists $lists): Page
    {
        return Inertia::render('money/Cheques', ['list' => fn () => $this->cheques($request, $ctx), 'contacts' => fn () => $lists->all($ctx, 'contacts')]);
    }

    // ---------- reading

    public function index(Request $request, Ctx $ctx): array
    {
        $this->allow('books.read');

        return $this->find($request, $ctx);
    }

    public function find(Request $request, Ctx $ctx): array
    {
        $q = $request->query();
        $where = ['p.company_id=?'];
        $values = [$ctx->co];
        $add = function (string $sql, ...$v) use (&$where, &$values) {
            $where[] = $sql;
            array_push($values, ...$v);
        };
        if (in_array($q['type'] ?? null, ['receipt', 'payment'], true)) {
            $add('p.type=?', $q['type']);
        }
        if (! empty($q['cheques'])) {
            $add('p.cheque_no IS NOT NULL');
        }
        if (in_array($q['status'] ?? null, ['pending', 'cleared', 'bounced'], true)) {
            $add('p.cheque_status=?', $q['status']);
        }
        if (! empty($q['contact_id'])) {
            $add('p.contact_id=?', $request->integer('contact_id'));
        }
        if (! empty($q['unmatched'])) {
            $add("p.status='approved' AND p.amount+p.tds > coalesce((SELECT sum(amount) FROM allocations a WHERE a.payment_id=p.id),0)");
        }
        if (! empty($q['q'])) {
            $like = $this->like($q['q']);
            $add("(p.number LIKE ? ESCAPE '\\' OR p.cheque_no LIKE ? ESCAPE '\\' OR c.name LIKE ? ESCAPE '\\')", $like, $like, $like);
        }
        if ($from = $this->day($q['from'] ?? null)) {
            $add('p.date>=?', $from);
        }
        if ($to = $this->day($q['to'] ?? null)) {
            $add('p.date<=?', $to);
        }
        $sql = self::FROM.implode(' AND ', $where);

        return [
            'rows' => Db::all("SELECT p.*, c.name contact, a.name account, coalesce((SELECT sum(amount) FROM allocations x WHERE x.payment_id=p.id),0) matched $sql ORDER BY p.date DESC, p.id DESC LIMIT ? OFFSET ?", ...$values, ...$this->page($request)),
            ...Db::one("SELECT count(*) total, coalesce(sum(CASE WHEN p.status='approved' THEN p.amount END),0) amount $sql", ...$values),
        ];
    }

    public function show(Ctx $ctx, int $id): array
    {
        $this->allow('books.read');

        return $this->payments->get($ctx->co, $id);
    }

    public function cheques(Request $request, Ctx $ctx): array
    {
        $this->allow('books.read');
        $q = $request->query();
        $where = ['p.company_id=?', 'p.cheque_no IS NOT NULL'];
        $values = [$ctx->co];
        if ($from = $this->day($q['from'] ?? null)) {
            $where[] = 'p.cheque_date>=?';
            $values[] = $from;
        }
        if ($to = $this->day($q['to'] ?? null)) {
            $where[] = 'p.cheque_date<=?';
            $values[] = $to;
        }
        if (! empty($q['contact_id'])) {
            $where[] = 'p.contact_id=?';
            $values[] = $request->integer('contact_id');
        }
        $totals = array_column(Db::all("SELECT p.type, count(*) count, sum(p.amount) amount, sum(p.cheque_status='pending') pending FROM payments p WHERE ".implode(' AND ', $where)." AND p.status='approved' GROUP BY p.type", ...$values), null, 'type');
        $type = ['in' => 'receipt', 'out' => 'payment'][$q['tab'] ?? ''] ?? $q['type'] ?? null;
        if (in_array($type, ['receipt', 'payment'], true)) {
            $where[] = 'p.type=?';
            $values[] = $type;
        }
        if (in_array($q['status'] ?? null, ['pending', 'cleared', 'bounced'], true)) {
            $where[] = 'p.cheque_status=?';
            $values[] = $q['status'];
        }
        $sql = self::FROM.implode(' AND ', $where);
        $none = ['count' => 0, 'amount' => 0, 'pending' => 0];

        return [
            'received' => $totals['receipt'] ?? $none, 'issued' => $totals['payment'] ?? $none,
            'rows' => Db::all("SELECT p.*, c.name contact, a.name account $sql ORDER BY p.cheque_date DESC, p.id DESC LIMIT ? OFFSET ?", ...$values, ...$this->page($request)),
            'total' => Db::one("SELECT count(*) n $sql", ...$values)['n'],
        ];
    }

    // ---------- writing

    private function allocations(): Field
    {
        return Field::rows(['document_id' => Field::id(), 'amount' => Field::money(1)])->default([]);
    }

    public function store(Request $request, Ctx $ctx): Response
    {
        $this->allow('accounting.write');
        $id = $this->payments->create($ctx, Input::check($request->all(), [
            'type' => Field::oneOf(['receipt', 'payment']), 'contact_id' => Field::id(), 'account_id' => Field::id(), 'date' => Field::date(), 'amount' => Field::money(1), 'tds' => Field::money()->default(0), 'method' => Field::oneOf(Payments::METHODS),
            'cheque_no' => Field::text(40), 'cheque_bank' => Field::text(120), 'cheque_date' => Field::date()->optional(), 'notes' => Field::text(1000), 'allocations' => $this->allocations(),
        ]));

        return $this->done(['id' => $id], "/payment/$id", 201);
    }

    public function match(Request $request, Ctx $ctx, int $id): Response
    {
        $this->allow('accounting.write');
        $this->payments->reallocate($ctx, $id, Input::check($request->all(), ['allocations' => $this->allocations()])['allocations']);

        return $this->done();
    }

    public function void(Request $request, Ctx $ctx, int $id): Response
    {
        $this->allow('approve');
        $this->payments->void($ctx, $id, $this->reason($request));

        return $this->done();
    }

    public function cheque(Request $request, Ctx $ctx, int $id): Response
    {
        $this->allow('accounting.write');
        ['status' => $status] = Input::check($request->all(), ['status' => Field::oneOf(['pending', 'cleared', 'bounced'])]);
        $p = Db::own('payments', $id, $ctx->co, 'That cheque');
        if (! $p['cheque_no'] || $p['status'] === 'void') {
            throw new Bad('That cheque is no longer open');
        }
        if ($status === 'bounced') {
            $this->payments->void($ctx, $id, 'Cheque bounced', bounced: true);
        } else {
            Db::run('UPDATE payments SET cheque_status=? WHERE id=?', $status, $id);
            Db::audit($ctx, "Cheque $status", "{$p['number']}, cheque {$p['cheque_no']}");
        }

        return $this->done();
    }
}
