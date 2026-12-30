<?php

namespace App\Http\Controllers\Books;

use App\Exceptions\Bad;
use App\Http\Controllers\Controller;
use App\Services\Companies;
use App\Services\Ledger;
use App\Services\Lists;
use App\Services\Reports;
use App\Services\Stock;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use App\Support\NepaliDate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** Journal vouchers, cash transfers, quick entries, bank accounts and matching, VAT settlement and opening balances. */
class JournalController extends Controller
{
    private const KINDS = ['journal', 'transfer', 'quick_payment', 'quick_receipt'];

    public function __construct(private readonly Ledger $ledger) {}

    // ---------- screens

    public function list(Request $request, Ctx $ctx, string $kind): Page
    {
        return Inertia::render('money/JournalList', ['kind' => $kind, 'list' => fn () => $this->index($request->duplicate(['kind' => $kind] + $request->query()), $ctx)]);
    }

    public function create(Ctx $ctx, Lists $lists, string $kind): Page
    {
        $this->allow('books.read');

        return Inertia::render('money/JournalNew', ['kind' => $kind, 'accounts' => fn () => $lists->all($ctx, 'accounts', ['active' => 1]), 'contacts' => fn () => $lists->all($ctx, 'contacts')]);
    }

    public function view(Ctx $ctx, int $id): Page
    {
        return Inertia::render('money/JournalView', ['journal' => fn () => $this->show($ctx, $id)]);
    }

    public function banks(Ctx $ctx, Lists $lists): Page
    {
        $this->allow('books.read');

        return Inertia::render('money/Banks', ['accounts' => fn () => $lists->all($ctx, 'accounts')]);
    }

    public function matching(Request $request, Ctx $ctx, Lists $lists): Page
    {
        $this->allow('books.read');
        $accounts = $lists->all($ctx, 'accounts');
        $own = collect($accounts['rows'])->whereIn('subtype', ['bank', 'cash']);
        $id = $request->integer('account') ?: ($own->first(fn ($a) => $a['subtype'] === 'bank' && $a['balance']) ?? $own->first())['id'] ?? null;

        return Inertia::render('money/BankMatch', ['accounts' => $accounts, 'account' => $id, 'to' => $this->day($request->query('to'), $this->today()), 'statement' => fn () => $id ? $this->bankLines($request, $ctx, $id) : null]);
    }

    public function openingScreen(Ctx $ctx, Lists $lists, Stock $stock): Page
    {
        $this->allow('books.read');

        return Inertia::render('money/Opening', ['accounts' => fn () => $lists->all($ctx, 'accounts'), 'contacts' => fn () => $lists->all($ctx, 'contacts'), 'opening' => fn () => $this->opening($ctx), 'stock' => fn () => $this->openingStock($ctx, $stock)]);
    }

    // ---------- entries

    public function index(Request $request, Ctx $ctx): array
    {
        $this->allow('books.read');
        ['kind' => $kind] = Input::check($request->query(), ['kind' => Field::oneOf(self::KINDS)]);
        $where = 'j.company_id=? AND j.kind=?';
        $values = [$ctx->co, $kind];
        if ($q = $request->query('q')) {
            $where .= " AND (j.number LIKE ? ESCAPE '\\' OR j.narration LIKE ? ESCAPE '\\')";
            array_push($values, $this->like($q), $this->like($q));
        }
        if ($from = $this->day($request->query('from'))) {
            $where .= ' AND j.date>=?';
            $values[] = $from;
        }
        if ($to = $this->day($request->query('to'))) {
            $where .= ' AND j.date<=?';
            $values[] = $to;
        }

        return [
            'rows' => Db::all("SELECT j.id, j.date, j.number, j.narration, (SELECT sum(debit) FROM journal_lines WHERE journal_id=j.id) amount, EXISTS (SELECT 1 FROM journals r WHERE r.reverses_id=j.id) cancelled FROM journals j WHERE $where ORDER BY j.date DESC, j.id DESC LIMIT ? OFFSET ?", ...$values, ...$this->page($request)),
            'total' => Db::one("SELECT count(*) n FROM journals j WHERE $where", ...$values)['n'],
        ];
    }

    public function show(Ctx $ctx, int $id): array
    {
        $this->allow('books.read');
        $j = Db::own('journals', $id, $ctx->co, 'That entry');

        return [
            ...$j, 'kind_name' => Reports::kindName($j['kind']), 'editable' => in_array($j['kind'], self::KINDS, true), 'by' => Db::one('SELECT name FROM users WHERE id=?', $j['created_by'])['name'] ?? null,
            'cancelled_by' => Db::one('SELECT id, number, narration FROM journals WHERE reverses_id=?', $id),
            'lines' => Db::all('SELECT l.*, a.code, a.name account, c.name contact FROM journal_lines l JOIN accounts a ON a.id=l.account_id LEFT JOIN contacts c ON c.id=l.contact_id WHERE l.journal_id=? ORDER BY l.id', $id),
        ];
    }

    public function store(Request $request, Ctx $ctx): Response
    {
        $this->allow('accounting.write');
        $b = Input::check($request->all(), ['kind' => Field::oneOf(self::KINDS), 'date' => Field::date(), 'narration' => Field::need('A short description', 500), 'lines' => Field::rows(['account_id' => Field::id(), 'contact_id' => Field::id()->optional(), 'debit' => Field::money()->default(0), 'credit' => Field::money()->default(0), 'note' => Field::text(300)], 2, 200, 'Enter at least one debit and one credit')]);
        $cash = 0;
        foreach ($b['lines'] as $i => $l) {
            $a = Db::own('accounts', $l['account_id'], $ctx->co, 'Account');
            $line = 'Line '.($i + 1);
            if ($l['contact_id']) {
                Db::own('contacts', $l['contact_id'], $ctx->co, 'Party');
            }
            if ($l['debit'] && $l['credit']) {
                throw new Bad("$line: use either debit or credit, not both");
            }
            if ($a['system_key'] === 'inventory') {
                throw new Bad('Stock value changes through bills, invoices and stock adjustments. Use one of those instead');
            }
            if (in_array($a['system_key'], ['ar', 'ap'], true) && ! $l['contact_id']) {
                throw new Bad("$line: pick the party for {$a['name']}");
            }
            $cash += in_array($a['subtype'], ['cash', 'bank'], true) ? 1 : 0;
        }
        if ($b['kind'] === 'transfer' && $cash < count($b['lines'])) {
            throw new Bad('Cash transfers move money between your own cash and bank accounts');
        }
        if (str_starts_with($b['kind'], 'quick') && ! $cash) {
            throw new Bad('Pick the bank or cash account');
        }
        $id = Db::tx(function () use ($ctx, $b) {
            $id = $this->ledger->post($ctx, $b);
            Db::audit($ctx, Reports::kindName($b['kind']).' recorded', Db::one('SELECT number FROM journals WHERE id=?', $id)['number']);

            return $id;
        });

        return $this->done(['id' => $id], "/journal/$id", 201);
    }

    public function void(Request $request, Ctx $ctx, int $id): Response
    {
        $this->allow('approve');
        $j = Db::own('journals', $id, $ctx->co, 'That entry');
        if (! in_array($j['kind'], self::KINDS, true)) {
            throw new Bad('Cancel this from the paper it came from');
        }
        $reason = $this->reason($request);
        Db::tx(function () use ($ctx, $j, $reason) {
            $this->ledger->reverse($ctx, $j['id'], $reason);
            Db::audit($ctx, 'Entry cancelled', "{$j['number']}: $reason");
        });

        return $this->done();
    }

    /** Moves the VAT collected, less the VAT paid, to what is payable to the tax office. */
    public function settleVat(Request $request, Ctx $ctx): Response
    {
        $this->allow('approve');
        ['date' => $date] = Input::check($request->all(), ['date' => Field::date()]);
        $sys = fn ($key) => $this->ledger->sys($ctx->co, $key);
        $out = -$this->ledger->balance($ctx->co, $sys('vat_out'), null, $date);
        if ($out <= 0) {
            throw new Bad('There is no VAT collected to settle up to that date');
        }
        $use = max(min($out, $this->ledger->balance($ctx->co, $sys('vat_in'), null, $date)), 0);
        $id = $this->ledger->post($ctx, ['kind' => 'journal', 'date' => $date, 'narration' => 'VAT settlement', 'lines' => [['account_id' => $sys('vat_out'), 'debit' => $out], ['account_id' => $sys('vat_in'), 'credit' => $use], ['account_id' => $sys('vat_due'), 'credit' => $out - $use]]]);
        Db::audit($ctx, 'VAT settled', $date);

        return $this->done(['id' => $id], status: 201);
    }

    // ---------- bank matching

    public function bankLines(Request $request, Ctx $ctx, int $id): array
    {
        $this->allow('books.read');
        $account = Db::own('accounts', $id, $ctx->co, 'Account');
        $to = $this->day($request->query('to'), $this->today());

        return [
            'account' => $account,
            'rows' => Db::all('SELECT l.id, j.date, j.number, j.narration, l.debit, l.credit, b.cleared_on FROM journal_lines l JOIN journals j ON j.id=l.journal_id LEFT JOIN bank_marks b ON b.line_id=l.id
                WHERE l.company_id=? AND l.account_id=? AND j.date<=? AND (b.line_id IS NULL OR j.date>=?) ORDER BY j.date, l.id', $ctx->co, $id, $to, NepaliDate::addDays($to, -60)),
            'book' => $this->ledger->balance($ctx->co, $id, null, $to),
            'cleared' => Db::one('SELECT coalesce(sum(l.debit-l.credit),0) b FROM bank_marks b JOIN journal_lines l ON l.id=b.line_id JOIN journals j ON j.id=l.journal_id WHERE l.company_id=? AND l.account_id=? AND j.date<=?', $ctx->co, $id, $to)['b'],
        ];
    }

    public function mark(Request $request, Ctx $ctx, Companies $companies): Response
    {
        $this->allow('accounting.write');
        $companies->require($ctx->co, 'matching');
        $b = Input::check($request->all(), ['line_id' => Field::id(), 'cleared' => Field::flag()]);
        $line = Db::own('journal_lines', $b['line_id'], $ctx->co, 'That line');
        if ($b['cleared']) {
            Db::run('INSERT INTO bank_marks VALUES (?,?,?,?) ON CONFLICT DO NOTHING', $line['id'], $ctx->co, $this->today(), $ctx->uid);
        } else {
            Db::run('DELETE FROM bank_marks WHERE line_id=? AND company_id=?', $line['id'], $ctx->co);
        }

        return $this->done();
    }

    // ---------- opening balances: saving again replaces the earlier set

    private function openingNow(int $co): ?array
    {
        return Db::one("SELECT * FROM journals j WHERE company_id=? AND kind='opening' AND NOT EXISTS (SELECT 1 FROM journals r WHERE r.reverses_id=j.id) ORDER BY id DESC LIMIT 1", $co);
    }

    public function opening(Ctx $ctx): array
    {
        $this->allow('books.read');
        $j = $this->openingNow($ctx->co);

        return ['date' => $j['date'] ?? null, 'lines' => $j ? Db::all("SELECT l.account_id, l.contact_id, l.debit, l.credit FROM journal_lines l JOIN accounts a ON a.id=l.account_id WHERE journal_id=? AND coalesce(a.system_key,'')<>'opening_equity'", $j['id']) : []];
    }

    public function saveOpening(Request $request, Ctx $ctx): Response
    {
        $this->allow('approve');
        $b = Input::check($request->all(), ['date' => Field::date(), 'lines' => Field::rows(['account_id' => Field::id(), 'contact_id' => Field::id()->optional(), 'debit' => Field::money()->default(0), 'credit' => Field::money()->default(0)], 0, 2000)]);
        $gap = 0;
        foreach ($b['lines'] as $l) {
            $a = Db::own('accounts', $l['account_id'], $ctx->co, 'Account');
            if (in_array($a['system_key'], ['inventory', 'opening_equity'], true)) {
                throw new Bad('Enter opening stock on each item instead');
            }
            if (in_array($a['system_key'], ['ar', 'ap'], true) && ! $l['contact_id']) {
                throw new Bad('Enter the balance of each customer and supplier, not one total');
            }
            if ($l['contact_id']) {
                Db::own('contacts', $l['contact_id'], $ctx->co, 'Party');
            }
            $gap += $l['debit'] - $l['credit'];
        }
        Db::tx(function () use ($ctx, $b, $gap) {
            if ($old = $this->openingNow($ctx->co)) {
                $this->ledger->reverse($ctx, $old['id'], 'Opening balances replaced');
            }
            $lines = array_values(array_filter($b['lines'], fn ($l) => $l['debit'] !== $l['credit']));
            if ($lines) {
                $this->ledger->post($ctx, ['kind' => 'opening', 'date' => $b['date'], 'narration' => 'Opening balances', 'lines' => [...$lines, ['account_id' => $this->ledger->sys($ctx->co, 'opening_equity'), 'credit' => $gap]]]);
            }
            Db::audit($ctx, 'Opening balances saved');
        });

        return $this->done();
    }

    public function openingStock(Ctx $ctx, Stock $stock): array
    {
        $this->allow('books.read');

        return ['rows' => $stock->opening($ctx->co)];
    }

    public function saveOpeningStock(Request $request, Ctx $ctx, Stock $stock): Response
    {
        $this->allow('approve');
        $b = Input::check($request->all(), ['date' => Field::date(), 'lines' => Field::rows(['product_id' => Field::id(), 'qty' => Field::whole(0, 10_000_000_000), 'rate' => Field::money()], 1, 2000, 'Nothing has changed')]);
        Db::tx(function () use ($ctx, $b, $stock) {
            $stock->setOpening($ctx, $b['date'], $b['lines']);
            Db::audit($ctx, 'Opening stock saved', count($b['lines']).' items');
        });

        return $this->done();
    }
}
