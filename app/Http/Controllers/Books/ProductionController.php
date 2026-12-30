<?php

namespace App\Http\Controllers\Books;

use App\Http\Controllers\Controller;
use App\Services\Companies;
use App\Services\Lists;
use App\Services\Production;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use App\Support\NepaliDate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** Recipes, batches, work orders, materials to buy and the production report. */
class ProductionController extends Controller
{
    public function __construct(private readonly Production $production, private readonly Companies $companies) {}

    // ---------- screens

    public function screen(Request $request, Ctx $ctx, Lists $lists): Page
    {
        return Inertia::render('making/Production', ['recipes' => fn () => $this->recipes($ctx), 'batches' => fn () => $this->batches($request, $ctx), 'products' => fn () => $lists->all($ctx, 'products', ['active' => 1])]);
    }

    public function workScreen(Request $request, Ctx $ctx, Lists $lists): Page
    {
        return Inertia::render('making/WorkOrders', ['list' => fn () => $this->work($request->duplicate($request->query() + ['status' => 'open']), $ctx), 'recipes' => fn () => $this->recipes($ctx), 'products' => fn () => $lists->all($ctx, 'products', ['active' => 1])]);
    }

    public function materialsScreen(Ctx $ctx): Page
    {
        return Inertia::render('making/Materials', ['list' => fn () => $this->materials($ctx)]);
    }

    public function reportScreen(Request $request, Ctx $ctx): Page
    {
        [$y, $m] = NepaliDate::parts(NepaliDate::toBs($this->today()));
        $q = ['from' => $request->query('from') ?: NepaliDate::monthRange($y, $m)['start'], 'to' => $request->query('to') ?: $this->today()];

        return Inertia::render('making/MakingReport', ['period' => $q, 'report' => fn () => $this->report($request->duplicate($q), $ctx)]);
    }

    // ---------- reading

    public function recipes(Ctx $ctx): array
    {
        $this->allow('books.read');

        return ['rows' => $this->production->recipes($ctx->co)];
    }

    public function batches(Request $request, Ctx $ctx): array
    {
        $this->allow('books.read');

        return $this->production->batches($ctx->co, ...$this->page($request));
    }

    public function work(Request $request, Ctx $ctx): array
    {
        $this->allow('books.read');

        return $this->production->work($ctx->co, $request->query('status'), ...$this->page($request));
    }

    public function materials(Ctx $ctx): array
    {
        $this->allow('books.read');

        return ['rows' => $this->production->materials($ctx->co)];
    }

    public function report(Request $request, Ctx $ctx): array
    {
        $this->allow('books.read');
        $q = Input::check($request->query(), ['from' => Field::date(), 'to' => Field::date()]);

        return $this->production->report($ctx->co, $q['from'], $q['to']);
    }

    // ---------- writing

    private function mayMake(Ctx $ctx): void
    {
        $this->allow('inventory.write');
        $this->companies->require($ctx->co, 'production');
    }

    public function saveRecipe(Request $request, Ctx $ctx, ?int $id = null): Response
    {
        $this->mayMake($ctx);
        $b = Input::check($request->all(), ['product_id' => Field::id(), 'qty' => Field::qty(), 'notes' => Field::text(500), 'labour' => Field::money()->default(0), 'active' => Field::flag()->default(true), 'lines' => Field::rows(['product_id' => Field::id(), 'qty' => Field::qty()], 1, 100, 'Add at least one part')]);

        return $this->done(['id' => $this->production->saveRecipe($ctx, $b, $id)], status: $id ? 200 : 201);
    }

    public function dropRecipe(Ctx $ctx, int $id): Response
    {
        $this->allow('inventory.write');
        Db::own('boms', $id, $ctx->co, 'That recipe');
        Db::run('DELETE FROM boms WHERE id=? AND company_id=?', $id, $ctx->co);
        Db::audit($ctx, 'Recipe deleted');

        return $this->done();
    }

    private function readBatch(Request $request, array $more = []): array
    {
        $part = ['product_id' => Field::id(), 'qty' => Field::qty()];
        $b = Input::check($request->all(), $more + [
            'date' => Field::date(), 'qty' => Field::qty(), 'rejected' => Field::whole(0, 1_000_000_000_000)->default(0), 'used' => Field::rows($part, 1, 100, 'Add at least one part')->optional(),
            'byproducts' => Field::rows($part + ['value' => Field::money()], 0, 20)->default([]), 'overhead' => Field::money()->default(0), 'account_id' => Field::id()->optional(), 'batch_no' => Field::text(60), 'expiry_date' => Field::date()->optional(), 'notes' => Field::text(500),
        ]);
        if ($b['overhead']) {
            $this->allow('accounting.write');
        }

        return $b;
    }

    public function make(Request $request, Ctx $ctx): Response
    {
        $this->mayMake($ctx);

        return $this->done(['id' => $this->production->make($ctx, $this->readBatch($request, ['bom_id' => Field::id(), 'warehouse_id' => Field::id()]))], status: 201);
    }

    public function void(Request $request, Ctx $ctx, int $id): Response
    {
        $this->allow('approve');
        $this->production->void($ctx, $id, $this->reason($request));

        return $this->done();
    }

    public function saveWork(Request $request, Ctx $ctx, ?int $id = null): Response
    {
        $this->mayMake($ctx);
        $b = Input::check($request->all(), ['bom_id' => Field::id(), 'warehouse_id' => Field::id(), 'qty' => Field::qty(), 'due_date' => Field::date()->optional(), 'person' => Field::text(120), 'notes' => Field::text(500)]);

        return $this->done(['id' => $this->production->saveWork($ctx, $b, $id)], status: $id ? 200 : 201);
    }

    public function start(Ctx $ctx, int $id): Response
    {
        $this->mayMake($ctx);
        $this->production->setWork($ctx, $id, 'started');

        return $this->done();
    }

    public function cancel(Ctx $ctx, int $id): Response
    {
        $this->allow('inventory.write');
        $this->production->setWork($ctx, $id, 'cancelled');

        return $this->done();
    }

    public function finish(Request $request, Ctx $ctx, int $id): Response
    {
        $this->mayMake($ctx);

        return $this->done(['id' => $this->production->finishWork($ctx, $id, $this->readBatch($request))], status: 201);
    }
}
