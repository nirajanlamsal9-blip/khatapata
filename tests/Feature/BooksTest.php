<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Companies;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB as Database;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BooksTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private int $company;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->company] = $this->business('owner@test.np');
    }

    private function business(string $email): array
    {
        $user = User::create(['email' => $email, 'name' => 'Owner', 'email_verified' => 1, 'password_hash' => password_hash('x', PASSWORD_BCRYPT, ['cost' => 4]), 'created_at' => Clock::ms()]);

        return [$user, app(Companies::class)->create(new Ctx(uid: $user->id), ['name' => 'Test Traders', 'pan' => '600000001', 'vat_registered' => true])];
    }

    private function signIn(User $user): static
    {
        return $this->actingAs($user)->withSession(['started_at' => time(), 'company' => $this->company]);
    }

    private function url(string $path): string
    {
        return "/api/c/{$this->company}/$path";
    }

    private function invoice(array $more = []): int
    {
        $contact = $this->postJson($this->url('contacts'), ['kind' => 'customer', 'name' => 'Ram'])->assertCreated()->json('id');
        $account = Database::table('accounts')->where('company_id', $this->company)->where('code', '4010')->value('id');

        return $this->postJson($this->url('documents/invoice'), $more + [
            'contact_id' => $contact, 'date' => now('Asia/Kathmandu')->toDateString(), 'approve' => true,
            'lines' => [['account_id' => $account, 'description' => 'Work', 'qty' => 2000, 'rate' => 50000, 'tax' => 'V13']],
        ])->assertCreated()->json('id');
    }

    public function test_pages_need_a_login(): void
    {
        $this->get('/')->assertOk();
        $this->get('/papers/invoice')->assertRedirect();
        $this->getJson($this->url('dashboard'))->assertUnauthorized();
    }

    public function test_an_invoice_adds_vat_and_the_ledger_balances(): void
    {
        $this->signIn($this->owner);
        $doc = $this->getJson($this->url('documents/'.$this->invoice()))->assertOk()->json();

        $this->assertSame([100000, 13000, 113000], [$doc['net'], $doc['vat'], $doc['total']]);
        $sum = Db::one('SELECT SUM(debit) d, SUM(credit) c FROM journal_lines');
        $this->assertSame($sum['d'], $sum['c']);
        $this->assertGreaterThan(0, $sum['d']);
    }

    public function test_the_database_refuses_to_change_a_posted_entry(): void
    {
        $this->signIn($this->owner);
        $this->invoice();

        $this->expectException(QueryException::class);
        Database::table('journal_lines')->update(['debit' => 1]);
    }

    public function test_one_business_cannot_open_the_books_of_another(): void
    {
        $this->signIn($this->owner);
        $id = $this->invoice();
        [$other] = $this->business('other@test.np');

        $this->signIn($other)->getJson($this->url("documents/$id"))->assertNotFound();
    }

    public function test_the_new_invoice_page_opens(): void
    {
        $this->signIn($this->owner)->get('/paper/new/invoice')
            ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('papers/PaperEdit')->where('type', 'invoice'));
    }

    public function test_an_export_keeps_its_customs_papers_and_shows_in_the_sales_register(): void
    {
        $this->signIn($this->owner);
        $account = Database::table('accounts')->where('company_id', $this->company)->where('code', '4010')->value('id');
        $id = $this->invoice(['is_export' => true, 'trade_country' => 'India', 'customs_no' => 'E-77', 'customs_date' => '2026-12-01', 'lines' => [['account_id' => $account, 'qty' => 1000, 'rate' => 50000, 'tax' => 'Z0']]]);

        $this->getJson($this->url("documents/$id"))->assertJson(['is_export' => 1, 'trade_country' => 'India', 'customs_no' => 'E-77', 'customs_date' => '2026-12-01', 'vat' => 0, 'zero' => 50000]);
        $this->getJson($this->url('reports/sales-register'))->assertOk()->assertJsonFragment(['country' => 'India', 'customs' => 'E-77', 'zero' => 50000]);
    }

    public function test_an_import_sends_its_vat_to_customs(): void
    {
        $this->signIn($this->owner);
        $supplier = $this->postJson($this->url('contacts'), ['kind' => 'supplier', 'name' => 'Delhi Traders'])->json('id');
        $bill = ['contact_id' => $supplier, 'date' => now('Asia/Kathmandu')->toDateString(), 'approve' => true, 'trade_country' => 'India', 'customs_no' => 'M-5', 'customs_date' => '2026-12-02', 'lines' => [['qty' => 1000, 'rate' => 100000, 'tax' => 'V13']]];

        $id = $this->postJson($this->url('documents/bill'), $bill + ['is_import' => true])->assertCreated()->json('id');
        $this->getJson($this->url("documents/$id"))->assertJson(['trade_country' => 'India', 'customs_date' => '2026-12-02', 'vat' => 13000, 'payable' => 100000]);
        $this->getJson($this->url('reports/purchase-register'))->assertJsonFragment(['country' => 'India', 'cdate' => '2026-12-02', 'ivat' => 13000]);

        // without the tick the customs papers are not kept
        $id = $this->postJson($this->url('documents/bill'), $bill)->assertCreated()->json('id');
        $this->getJson($this->url("documents/$id"))->assertJson(['is_import' => 0, 'trade_country' => null, 'customs_no' => null, 'payable' => 113000]);
        $this->postJson($this->url('documents/bill'), ['is_import' => true, 'customs_date' => 'soon'] + $bill)->assertStatus(400);
    }

    public function test_additional_cost_goes_into_stock_and_the_books_still_agree(): void
    {
        $this->signIn($this->owner);
        $supplier = $this->postJson($this->url('contacts'), ['kind' => 'supplier', 'name' => 'Delhi Traders'])->json('id');
        $unit = Database::table('units')->where('company_id', $this->company)->value('id');
        $item = fn (string $name) => $this->postJson($this->url('products'), ['name' => $name, 'sku' => $name, 'unit_id' => $unit, 'kind' => 'goods', 'track_stock' => true, 'tax' => 'V13', 'sale_rate' => 0, 'purchase_rate' => 0])->assertCreated()->json('id');
        [$a, $b] = [$item('A'), $item('B')];
        $account = fn (string $key) => Database::table('accounts')->where('company_id', $this->company)->where('system_key', $key)->value('id');
        $freight = Database::table('accounts')->where('company_id', $this->company)->where('code', '5030')->value('id');
        $balance = fn (int $id) => (int) Database::table('journal_lines')->where('account_id', $id)->selectRaw('coalesce(sum(debit-credit),0) b')->value('b');
        $bill = [
            'contact_id' => $supplier, 'date' => now('Asia/Kathmandu')->toDateString(), 'approve' => true, 'is_import' => true,
            'lines' => [['product_id' => $a, 'qty' => 1000, 'rate' => 100000, 'tax' => 'V13'], ['product_id' => $b, 'qty' => 2000, 'rate' => 100000, 'tax' => 'V13']],
            'costs' => [['name' => 'Freight', 'amount' => 10000], ['name' => 'Customs duty', 'account_id' => $account('customs_payable'), 'amount' => 5000], ['name' => 'Clearing', 'account_id' => $freight, 'amount' => 1000]],
        ];
        $id = $this->postJson($this->url('documents/bill'), $bill)->assertCreated()->json('id');
        $d = $this->getJson($this->url("documents/$id"))->json();

        $this->assertSame([5333, 10667], array_column($d['lines'], 'extra'));
        $this->assertSame([300000, 39000, 339000, 310000, 310000], [$d['net'], $d['vat'], $d['total'], $d['payable'], $d['due']]);
        $this->assertSame([316000, -310000, -44000, -1000], [$balance($account('inventory')), $balance($account('ap')), $balance($account('customs_payable')), $balance($freight)]);
        $this->assertSame(316000, (int) Database::table('stock_moves')->sum('value'));

        // a wrong account is refused, and cancelling puts everything back
        $this->postJson($this->url('documents/bill'), ['costs' => [['name' => 'x', 'account_id' => $account('ar'), 'amount' => 1]]] + $bill)->assertStatus(400);
        $this->postJson($this->url("documents/$id/void"), ['reason' => 'wrong'])->assertSuccessful();
        $this->assertSame([0, 0, 0, 0], [$balance($account('inventory')), $balance($account('ap')), $balance($account('customs_payable')), $balance($freight)]);
        $this->assertSame(0, (int) Database::table('stock_moves')->sum('value'));
    }

    public function test_a_new_account_gets_the_next_code_of_its_group(): void
    {
        $this->signIn($this->owner);
        $code = fn (array $a) => Database::table('accounts')->where('id', $this->postJson($this->url('accounts'), $a + ['active' => true])->assertCreated()->json('id'))->value('code');

        $last = Database::table('accounts')->where('company_id', $this->company)->where('subtype', 'expense')->max('code');
        $this->assertSame((string) ($last + 10), $code(['name' => 'Shop decoration', 'type' => 'expense', 'subtype' => 'expense']));
        $this->assertSame((string) ($last + 20), $code(['name' => 'Festival', 'type' => 'expense', 'subtype' => 'expense', 'code' => '']));
        $this->assertSame('MY-1', $code(['name' => 'Own code', 'type' => 'income', 'subtype' => 'income', 'code' => 'MY-1']));
    }
}
