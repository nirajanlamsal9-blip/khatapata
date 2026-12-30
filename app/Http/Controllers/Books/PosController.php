<?php

namespace App\Http\Controllers\Books;

use App\Exceptions\Bad;
use App\Http\Controllers\Controller;
use App\Services\Companies;
use App\Services\Lists;
use App\Services\Pos;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

class PosController extends Controller
{
    public function __construct(private readonly Pos $pos, private readonly Companies $companies) {}

    public function screen(Ctx $ctx, Lists $lists): Page
    {
        $all = fn (string $table, array $q = []) => fn () => $lists->all($ctx, $table, $q);

        return Inertia::render('Pos', ['counter' => fn () => $this->counter($ctx), 'products' => $all('products', ['active' => 1]), 'categories' => $all('categories'), 'units' => $all('units'), 'contacts' => $all('contacts', ['active' => 1, 'kind' => 'customer'])]);
    }

    private function seller(Ctx $ctx): void
    {
        if (! $this->pos->maySell($ctx)) {
            throw new Bad('POS is not switched on for your role. Ask an owner or admin', 403);
        }
    }

    public function counter(Ctx $ctx): array
    {
        $this->seller($ctx);

        return $this->pos->counter($ctx->co);
    }

    public function sales(Request $request, Ctx $ctx): array
    {
        $this->seller($ctx);

        return $this->pos->day($ctx, $this->day($request->query('date'), $this->today()));
    }

    /** How a POS sale was paid; null for a bill that was not made in POS. */
    public function receipt(Ctx $ctx, int $id): Response
    {
        Db::own('documents', $id, $ctx->co, 'That bill');

        return JsonResponse::fromJsonString(json_encode($this->pos->receipt($ctx->co, $id)));
    }

    private function cart(): array
    {
        $line = ['product_id' => Field::id(), 'qty' => Field::qty(), 'rate' => Field::money(0, 1_000_000_000_000)->optional(), 'disc_bp' => Field::whole(0, 10000)->default(0)];

        return ['lines' => Field::rows($line, 1, 300, 'Add an item first'), 'contact_id' => Field::id()->optional(), 'discount' => Field::money()->default(0), 'notes' => Field::text(500)];
    }

    public function sell(Request $request, Ctx $ctx): Response
    {
        $this->seller($ctx);
        $this->companies->require($ctx->co, 'pos');
        $b = Input::check($request->all(), ['key' => Field::need('A key', 60, '/^.{8,}$/')] + $this->cart() + [
            'hold_id' => Field::id()->optional(), 'tendered' => Field::money()->optional(),
            'pays' => Field::rows(['account_id' => Field::id(), 'method' => Field::oneOf(['cash', 'bank', 'esewa', 'khalti', 'fonepay', 'card']), 'amount' => Field::money(1)], 0, 6)->default([]),
        ]);

        return $this->done($this->pos->sell($ctx, $b), status: 201);
    }

    public function hold(Request $request, Ctx $ctx): Response
    {
        $this->seller($ctx);
        $this->companies->require($ctx->co, 'pos');
        $cart = Input::check($request->all(), $this->cart());
        ['label' => $label] = Input::check($request->all(), ['label' => Field::need('A name', 60)]);
        if (Db::one('SELECT count(*) n FROM pos_holds WHERE company_id=?', $ctx->co)['n'] >= 100) {
            throw new Bad('100 bills are already on hold. Finish some first');
        }
        $id = Db::tx(function () use ($request, $ctx, $label, $cart) {
            if ($request->integer('instead_of')) { // a held bill that was opened and is put back
                Db::run('DELETE FROM pos_holds WHERE id=? AND company_id=?', $request->integer('instead_of'), $ctx->co);
            }

            return Db::insert('pos_holds', ['company_id' => $ctx->co, 'label' => $label, 'cart' => json_encode($cart, JSON_UNESCAPED_UNICODE), 'created_by' => $ctx->uid, 'created_at' => Clock::ms()]);
        });

        return $this->done(['id' => $id], status: 201);
    }

    public function dropHold(Ctx $ctx, int $id): Response
    {
        $this->seller($ctx);
        Db::own('pos_holds', $id, $ctx->co, 'That held bill');
        Db::run('DELETE FROM pos_holds WHERE id=? AND company_id=?', $id, $ctx->co);

        return $this->done();
    }

    public function settings(Request $request, Ctx $ctx): Response
    {
        $this->allow('admin');
        $b = Input::check($request->all(), ['pos_sales' => Field::flag(), 'pos_inclusive' => Field::flag()]);
        Db::update('companies', $ctx->co, Input::row($b));
        Db::audit($ctx, 'POS settings changed', ($b['pos_sales'] ? 'Sales staff can sell' : 'Sales staff cannot sell').', rates '.($b['pos_inclusive'] ? 'with' : 'without').' VAT');

        return $this->done();
    }
}
