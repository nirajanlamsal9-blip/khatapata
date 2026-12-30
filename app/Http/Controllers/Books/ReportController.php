<?php

namespace App\Http\Controllers\Books;

use App\Exceptions\Bad;
use App\Http\Controllers\Controller;
use App\Services\Companies;
use App\Services\Dashboard;
use App\Services\Documents;
use App\Services\Lists;
use App\Services\Reports;
use App\Support\Access;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\NepaliDate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;

/** Home, the search at the top, and every report. */
class ReportController extends Controller
{
    /** Reports that belong to the Premium plan. */
    private const INSIGHT = '/^(ratios|product-profitability|.*-monthly)$/D';

    public function __construct(private readonly Reports $reports, private readonly Lists $lists) {}

    // ---------- screens

    public function home(Ctx $ctx, Dashboard $dashboard): Page
    {
        return Inertia::render('Dashboard', ['data' => fn () => $this->dashboard($ctx, $dashboard)]);
    }

    public function list(): Page
    {
        return Inertia::render('reports/ReportHome');
    }

    /** The period is remembered, so the next report opens for the same dates. */
    public function view(Request $request, Ctx $ctx, string $key): Page
    {
        $session = $request->session();
        $period = $request->has('from') || $request->has('to') ? [] : $session->get('period', []);

        return Inertia::render('reports/ReportView', ['reportKey' => $key, 'report' => function () use ($request, $ctx, $key, $period, $session) {
            $report = $this->show($request->duplicate($request->query() + $period), $ctx, $key);
            if ($request->has('to')) {
                $session->put('period', ['from' => $report['from'], 'to' => $report['to']]);
            }

            return $report;
        }]);
    }

    // ---------- figures

    public function dashboard(Ctx $ctx, Dashboard $dashboard): array
    {
        return $dashboard->show($ctx->co, $ctx->can('reports') ? $ctx->reports : null);
    }

    public function show(Request $request, Ctx $ctx, string $key): array
    {
        $capability = Reports::capability($key);
        if (! $ctx->can($capability)) {
            throw new Bad('Your role does not allow that report', 403);
        }
        $group = Access::groupOf($key);
        if ($capability === 'reports' && $group && ! in_array($group, $ctx->reports, true)) {
            throw new Bad('The owner has not opened this report to your role', 403);
        }
        if (preg_match(self::INSIGHT, $key)) {
            app(Companies::class)->require($ctx->co, 'insight');
        }
        if ($key === 'net-trading-assets') {
            app(Companies::class)->require($ctx->co, 'trading');
        }
        $today = $this->today();
        $q = ['from' => $this->day($request->query('from'), NepaliDate::fiscalYear($today)['start']), 'to' => $this->day($request->query('to'), $today)];
        if ($q['from'] > $q['to']) {
            throw new Bad('The start date is after the end date');
        }
        foreach (['account_id', 'contact_id', 'product_id', 'warehouse_id'] as $k) {
            if ($request->query($k)) {
                $q[$k] = (int) $request->query($k);
            }
        }
        if ($request->query('by') === 'bill') {
            $q['by'] = 'bill';
        }
        if ($key === 'gl-detail' && ! empty($q['account_id']) && $this->lists->isHidden($ctx, Db::one('SELECT type FROM accounts WHERE id=? AND company_id=?', $q['account_id'], $ctx->co)['type'] ?? null)) {
            throw new Bad('The owner has not opened this account to your role', 403);
        }

        return [...$this->reports->run($ctx->co, $key, $q), 'from' => $q['from'], 'to' => $q['to']];
    }

    public function vat(Ctx $ctx, string $from, string $to): array
    {
        $this->allow('books.read');

        return $this->reports->vatFigures($ctx->co, $this->day($from), $this->day($to));
    }

    // ---------- finding things

    public function team(Ctx $ctx): array
    {
        return Db::all('SELECT u.id, u.name FROM memberships m JOIN users u ON u.id=m.user_id WHERE m.company_id=? ORDER BY u.name', $ctx->co);
    }

    public function search(Request $request, Ctx $ctx): array
    {
        $text = (string) $request->query('q');
        if (mb_strlen($text) < 2) {
            return [];
        }
        $q = $this->like($text);
        $co = $ctx->co;
        $books = $ctx->can('books.read');

        return [
            ...array_map(fn ($r) => ['title' => $r['name'], 'sub' => ['supplier' => 'Supplier', 'lead' => 'Lead'][$r['kind']] ?? 'Customer', 'link' => "/contact/{$r['id']}"], Db::all("SELECT id, name, kind FROM contacts WHERE company_id=? AND (name LIKE ? ESCAPE '\\' OR pan LIKE ? ESCAPE '\\' OR phone LIKE ? ESCAPE '\\') LIMIT 6", $co, $q, $q, $q)),
            ...array_map(fn ($r) => ['title' => $r['name'], 'sub' => "Item {$r['sku']}", 'link' => "/inventory/products?edit={$r['id']}"], Db::all("SELECT id, name, sku FROM products WHERE company_id=? AND (name LIKE ? ESCAPE '\\' OR sku LIKE ? ESCAPE '\\' OR barcode LIKE ? ESCAPE '\\') LIMIT 6", $co, $q, $q, $q)),
            ...array_map(fn ($r) => ['title' => $r['number'] ?: 'Draft', 'sub' => Documents::TYPES[$r['type']]['name'], 'link' => "/paper/{$r['id']}"], Db::all("SELECT id, number, type FROM documents WHERE company_id=? AND (number LIKE ? ESCAPE '\\' OR reference LIKE ? ESCAPE '\\') AND (? OR type IN ('quotation','sales_order','invoice','credit_note')) ORDER BY id DESC LIMIT 6", $co, $q, $q, $books)),
            ...($books ? array_map(fn ($r) => ['title' => $r['name'], 'sub' => "Account {$r['code']}", 'link' => "/reports/gl-detail?account_id={$r['id']}"], Db::all("SELECT id, name, code FROM accounts WHERE company_id=? AND (name LIKE ? ESCAPE '\\' OR code LIKE ? ESCAPE '\\') LIMIT 5", $co, $q, $q)) : []),
        ];
    }
}
