<?php

namespace App\Services;

use App\Models\User;
use App\Support\Access;
use App\Support\Barcode;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\NepaliDate;

/** Sample books for a made-up agro trading shop, posted through the same services as real entries. */
class Demo
{
    public const EMAIL = 'visitor@demo.invalid';

    private int $seed;

    public function __construct(private readonly Companies $companies, private readonly Ledger $ledger, private readonly Documents $documents, private readonly Payments $payments, private readonly Stock $stock, private readonly Production $production, private readonly Payroll $payroll) {}

    private function random(int $n): int
    {
        $this->seed = (int) fmod($this->seed * 1103515245.0 + 12345, 2147483648);

        return ($this->seed >> 12) % $n;
    }

    /**
     * The look-only demo login. One login is shared by all visitors, and nobody can change anything through it.
     * Its books are made again every two weeks, so the dates stay fresh.
     */
    public function visitor(): User
    {
        return Db::tx(function () {
            $uid = Db::one('SELECT id FROM users WHERE email=?', self::EMAIL)['id'] ?? Db::insert('users', ['email' => self::EMAIL, 'name' => 'Demo visitor', 'password_hash' => User::NO_PASSWORD, 'created_at' => Clock::ms()]);
            if (! Db::one('SELECT c.id FROM memberships m JOIN companies c ON c.id=m.company_id WHERE m.user_id=? AND c.created_at>?', $uid, Clock::ms() - 14 * 86400_000)) {
                Db::run('DELETE FROM memberships WHERE user_id=?', $uid);
                $ctx = new Ctx(uid: $uid);
                $ctx->co = $this->companies->create($ctx, ['name' => 'Demo Agro Traders', 'pan' => '900000001', 'address' => 'Kathmandu', 'industry' => 'Agro inputs and veterinary']);
                Db::run("UPDATE companies SET plan='business' WHERE id=?", $ctx->co);
                $this->fill($ctx);
                // An accountant sees the books and reports, but not the team, its codes or the activity log.
                Db::run("UPDATE memberships SET role='accountant' WHERE company_id=?", $ctx->co);
            }
            // made-up books, so every report is open
            Db::run('UPDATE companies SET report_rights=? WHERE id=(SELECT company_id FROM memberships WHERE user_id=?)', json_encode(['accountant' => array_keys(Access::groups())]), $uid);

            return User::findOrFail($uid);
        });
    }

    public function fill(Ctx $ctx): void
    {
        Db::tx(fn () => $this->books($ctx));
    }

    private function books(Ctx $ctx): void
    {
        $co = $ctx->co;
        $this->seed = 7;
        $today = NepaliDate::today();
        $fy = NepaliDate::fiscalYear($today)['start'];
        $start = NepaliDate::diffDays($today, $fy) > 20 ? $fy : NepaliDate::addDays($today, -60);
        $account = fn ($code) => Db::one('SELECT id FROM accounts WHERE company_id=? AND code=?', $co, $code)['id'];
        $unit = fn ($symbol) => Db::one('SELECT id FROM units WHERE company_id=? AND symbol=?', $co, $symbol)['id'];
        $warehouse = Db::one('SELECT id FROM warehouses WHERE company_id=? ORDER BY id LIMIT 1', $co)['id'];
        Db::update('accounts', $account('1110'), ['name' => 'Himal Sample Bank', 'bank_name' => 'Himal Sample Bank', 'bank_account' => '0000-SAMPLE-01'], $co);
        [$seeds, $feed, $tools] = array_map(fn ($name) => Db::insert('categories', ['company_id' => $co, 'name' => $name]), ['Seeds', 'Feed and fertilizer', 'Tools']);
        $items = array_map(function ($i) use ($co, $unit) {
            [$sku, $name, $category, $u, $tax, $sale, $purchase, $level] = $i;

            return ['id' => Db::insert('products', ['company_id' => $co, 'sku' => $sku, 'name' => $name, 'category_id' => $category, 'unit_id' => $unit($u), 'tax' => $tax, 'sale_rate' => $sale, 'purchase_rate' => $purchase, 'reorder_level' => $level * 1000]), 'u' => $u, 'tax' => $tax, 'sale_rate' => $sale, 'purchase_rate' => $purchase, 'base' => $level];
        }, [
            ['MZ-SEED', 'Hybrid maize seed', $seeds, 'kg', 'EX', 38000, 31000, 400], ['RC-SEED', 'Paddy seed, Khumal type', $seeds, 'kg', 'EX', 14500, 11500, 500],
            ['ORG-FERT', 'Organic fertilizer 50 kg', $feed, 'sack', 'V13', 185000, 148000, 60], ['PLT-FEED', 'Poultry feed 50 kg', $feed, 'sack', 'V13', 342000, 289000, 50],
            ['SPR-16', 'Knapsack sprayer 16 L', $tools, 'pcs', 'V13', 415000, 318000, 12], ['HOE-01', 'Steel hoe', $tools, 'pcs', 'V13', 78000, 54000, 25], ['DRIP-100', 'Drip irrigation kit', $tools, 'box', 'V13', 890000, 705000, 6],
        ]);
        [$shops, $farms, $goods, $services] = array_map(fn ($name) => Db::insert('contact_groups', ['company_id' => $co, 'name' => $name]), ['Retail shops', 'Cooperatives and farms', 'Goods suppliers', 'Rent and services']);
        $person = fn (string $kind, ?int $group, string $name, ?string $pan, string $address, int $days = 30) => Db::insert('contacts', ['company_id' => $co, 'group_id' => $group, 'kind' => $kind, 'name' => $name, 'pan' => $pan, 'address' => $address, 'phone' => '98000000'.(10 + $this->random(89)), 'credit_days' => $days]);
        $buyers = [$person('customer', $shops, 'Sagarmatha Krishi Pasal', '900000011', 'Banepa'), $person('customer', $shops, 'Annapurna Agro Centre', '900000022', 'Pokhara'), $person('customer', $farms, 'Terai Farmers Cooperative', '900000033', 'Bharatpur', 45), $person('customer', $farms, 'Green Valley Farm', '900000044', 'Dhulikhel', 15)];
        $sellers = [$person('supplier', $goods, 'Everest Seed Traders', '900000055', 'Biratnagar'), $person('supplier', $goods, 'Lumbini Feed Industries', '900000066', 'Butwal'), $person('supplier', $goods, 'Kathmandu Tool House', '900000077', 'Kathmandu')];
        $landlord = $person('supplier', $services, 'Shrestha House Rent', '900000088', 'Lalitpur', 0);
        $internet = $person('supplier', $services, 'Valley Internet Service', '900000099', 'Kathmandu', 7);
        $person('lead', null, 'Bagmati Nursery', null, 'Hetauda');

        $bank = $account('1110');
        $cash = $account('1010');
        $post = fn ($kind, $date, $narration, $lines) => $this->ledger->post($ctx, ['kind' => $kind, 'date' => $date, 'narration' => $narration, 'lines' => $lines]);
        $post('opening', $start, 'Opening balances', [['account_id' => $bank, 'debit' => 320000000], ['account_id' => $cash, 'debit' => 8500000], ['account_id' => $account('1510'), 'debit' => 24000000], ['account_id' => $account('2410'), 'credit' => 60000000], ['account_id' => $account('3010'), 'credit' => 292500000]]);
        $line = fn ($p, $q, $rate) => ['product_id' => $p['id'], 'qty' => $q * 1000, 'rate' => $rate, 'disc_bp' => 0, 'tax' => $p['tax'], 'unit' => $p['u']];
        $from = [$sellers[0], $sellers[0], $sellers[1], $sellers[1], $sellers[2], $sellers[2], $sellers[2]];
        $bill = 410;
        $days = NepaliDate::diffDays($today, $start);
        $open = [];
        $buy = function (string $date, array $which, int $times) use (&$bill, &$open, $ctx, $items, $from, $line) {
            $lines = array_map(fn ($i) => $line($items[$i], $items[$i]['base'] * $times, $items[$i]['purchase_rate'] + $this->random(5) * 100), $which);
            $id = $this->documents->save($ctx, 'bill', ['date' => $date, 'contact_id' => $from[$which[0]], 'reference' => 'B-'.++$bill, 'lines' => $lines], approve: true);
            $open[] = ['id' => $id, 'date' => $date, 'who' => $from[$which[0]], 'type' => 'payment', 'done' => false];
        };
        $sets = [[0, 1], [2, 3], [4, 5, 6]];
        foreach ($sets as $set) {
            $buy($start, $set, 3);
        }
        for ($d = 1; $d <= $days; $d++) {
            $date = NepaliDate::addDays($start, $d);
            foreach ($open as &$o) { // settle older bills
                if ($o['done'] || NepaliDate::diffDays($date, $o['date']) < ($o['type'] === 'receipt' ? 18 + $o['id'] % 17 : 24) || ($o['type'] === 'receipt' && $o['id'] % 6 === 0)) {
                    continue;
                }
                $due = $this->documents->due($o['id']);
                if ($due > 0) {
                    $this->payments->create($ctx, ['type' => $o['type'], 'contact_id' => $o['who'], 'account_id' => $bank, 'date' => $date, 'amount' => $due, 'method' => $o['id'] % 3 ? 'bank' : 'cheque', 'cheque_no' => $o['id'] % 3 ? null : (string) (700100 + $o['id']), 'allocations' => [['document_id' => $o['id'], 'amount' => $due]]]);
                }
                $o['done'] = true;
            }
            unset($o);
            if ($d % 30 === 5) {
                $this->documents->save($ctx, 'expense', ['date' => $date, 'contact_id' => $landlord, 'reference' => "RENT-$d", 'tds_bp' => 1000, 'lines' => [['account_id' => $account('6030'), 'description' => 'Shop rent', 'qty' => 1000, 'rate' => 4500000, 'disc_bp' => 0, 'tax' => 'EX']], 'pay' => ['account_id' => $bank, 'method' => 'bank']], approve: true);
                $this->documents->save($ctx, 'expense', ['date' => $date, 'contact_id' => $internet, 'reference' => "NET-$d", 'lines' => [['account_id' => $account('6050'), 'description' => 'Office internet', 'qty' => 1000, 'rate' => 250000, 'disc_bp' => 0, 'tax' => 'V13']], 'pay' => ['account_id' => $cash, 'method' => 'cash']], approve: true);
            }
            if ($d % 15 === 0 && ($spare = $this->ledger->balance($co, $cash) - 6000000) > 0) {
                $post('transfer', $date, 'Cash deposited in bank', [['account_id' => $bank, 'debit' => $spare], ['account_id' => $cash, 'credit' => $spare]]);
            }
            if ($d % 30 === 28) {
                $post('quick_payment', $date, 'Staff salaries', [['account_id' => $account('6020'), 'debit' => 9800000], ['account_id' => $bank, 'credit' => 9800000]]);
            }
            if ($d % 40 === 20) {
                $fuel = 640000 + $this->random(9) * 10000;
                $post('quick_payment', $date, 'Delivery fuel', [['account_id' => $account('6060'), 'debit' => $fuel], ['account_id' => $cash, 'credit' => $fuel]]);
            }
            $low = array_filter($sets, fn ($set) => array_filter($set, fn ($i) => $this->stock->onHand($co, $items[$i]['id'])['qty'] < $items[$i]['base'] * 1100));
            if ($days - $d > 3) {
                foreach ($low as $set) {
                    $buy($date, $set, 2 + $this->random(2));
                }
            }
            if ($d % 2 !== 0 && $d !== $days) {
                continue;
            }
            $picks = [$this->random(7), $this->random(7)];
            $who = $buyers[$this->random(4)];
            $counter = $this->random(4) === 0;
            $lines = [];
            foreach (array_unique($picks) as $i) {
                $q = max(1, (int) floor($items[$i]['base'] * (16 + $this->random(34)) / 100 + 0.5));
                if ($this->stock->onHand($co, $items[$i]['id'])['qty'] >= $q * 1000) {
                    $lines[] = ['disc_bp' => $d % 8 === 0 ? 500 : 0] + $line($items[$i], $q, $items[$i]['sale_rate']);
                }
            }
            if (! $lines) {
                continue;
            }
            $walkIn = Db::one("SELECT id FROM contacts WHERE company_id=? AND name='Cash customer'", $co)['id'];
            $id = $this->documents->save($ctx, 'invoice', ['date' => $date, 'contact_id' => $counter ? $walkIn : $who, 'lines' => $lines, 'pay' => $counter || $d === $days ? ['account_id' => $cash, 'method' => 'cash'] : null], approve: true);
            if (! $counter && $d !== $days) {
                $open[] = ['id' => $id, 'date' => $date, 'who' => $who, 'type' => 'receipt', 'done' => false];
            }
            if ($d === 22) {
                $first = Db::one('SELECT id FROM doc_lines WHERE document_id=? LIMIT 1', $id)['id'];
                $this->documents->save($ctx, 'credit_note', ['date' => $date, 'ref_doc_id' => $id, 'reason' => 'Damaged bag', 'restock' => false, 'lines' => [['ref_line_id' => $first, 'qty' => 1000]]], approve: true);
            }
        }
        Db::run("UPDATE payments SET cheque_status='cleared' WHERE company_id=? AND cheque_status='pending' AND date<?", $co, NepaliDate::addDays($today, -9));
        $this->documents->save($ctx, 'quotation', ['date' => $today, 'contact_id' => $buyers[2], 'lines' => [$line($items[6], 8, 870000)], 'notes' => 'Price valid for 15 days']);
        $this->documents->save($ctx, 'invoice', ['date' => $today, 'contact_id' => $buyers[1], 'lines' => [$line($items[5], 4, 78000)]]);
        $this->stock->adjust($ctx, ['kind' => 'adjustment', 'date' => $today, 'reason' => 'Damaged in store', 'lines' => [['product_id' => $items[1]['id'], 'warehouse_id' => $warehouse, 'qty' => -3000]]]);
        Db::insert('deals', ['company_id' => $co, 'title' => 'Drip kits for 12 farms', 'contact_id' => $buyers[2], 'stage' => 'offer', 'amount' => 9600000, 'closing_date' => NepaliDate::addDays($today, 14), 'created_at' => Clock::ms()]);
        Db::insert('deals', ['company_id' => $co, 'title' => 'Monthly feed supply', 'contact_id' => $buyers[3], 'stage' => 'talking', 'amount' => 41000000, 'closing_date' => NepaliDate::addDays($today, 30), 'created_at' => Clock::ms()]);
        Db::insert('tasks', ['company_id' => $co, 'title' => 'File this month’s VAT return', 'due_date' => NepaliDate::addDays($today, 9), 'created_at' => Clock::ms()]);
        Db::insert('tasks', ['company_id' => $co, 'title' => 'Count stock in main warehouse', 'due_date' => NepaliDate::addDays($today, 3), 'created_at' => Clock::ms()]);
        $this->workshop($ctx, $items, $warehouse, $unit('pcs'));
    }

    /** Barcodes, a recipe with work orders, and staff. */
    private function workshop(Ctx $ctx, array $items, int $warehouse, int $pieces): void
    {
        $co = $ctx->co;
        $today = NepaliDate::today();
        foreach ($items as $p) {
            Db::update('products', $p['id'], ['barcode' => Barcode::shop($p['id'])], $co);
        }
        $kit = Db::insert('products', ['company_id' => $co, 'sku' => 'KIT-GDN', 'name' => 'Kitchen garden starter kit', 'unit_id' => $pieces, 'tax' => 'V13', 'sale_rate' => 145000]);
        Db::update('products', $kit, ['barcode' => Barcode::shop($kit)], $co);
        // The kit's parts come in first, so making it never leaves the shop short.
        [$seed, $hoe] = [$items[0]['id'], $items[5]['id']];
        $this->stock->adjust($ctx, ['kind' => 'adjustment', 'date' => $today, 'reason' => 'Found in stock count', 'lines' => [['product_id' => $seed, 'warehouse_id' => $warehouse, 'qty' => 10000, 'rate' => 31000], ['product_id' => $hoe, 'warehouse_id' => $warehouse, 'qty' => 5000, 'rate' => 54000]]]);
        $bom = Db::insert('boms', ['company_id' => $co, 'product_id' => $kit, 'qty' => 1000, 'notes' => 'Pack in the small carton']);
        foreach ([$seed, $hoe] as $part) {
            Db::insert('bom_lines', ['bom_id' => $bom, 'company_id' => $co, 'product_id' => $part, 'qty' => 1000]);
        }
        $this->production->make($ctx, ['bom_id' => $bom, 'date' => $today, 'warehouse_id' => $warehouse, 'qty' => 5000, 'batch_no' => 'KG-01']);
        $this->production->saveWork($ctx, ['bom_id' => $bom, 'warehouse_id' => $warehouse, 'qty' => 20000, 'due_date' => NepaliDate::addDays($today, 5), 'person' => 'Kamal Rai']);
        $this->production->saveWork($ctx, ['bom_id' => $bom, 'warehouse_id' => $warehouse, 'qty' => 400000, 'due_date' => NepaliDate::addDays($today, 20), 'notes' => 'Festival order']);
        $staff = [];
        foreach ([['Sunita Tamang', 'Shop manager', 4200000, 800000, 1], ['Bikash Chaudhary', 'Sales staff', 2500000, 500000, 1], ['Kamal Rai', 'Store and delivery', 2200000, 400000, 0]] as $i => [$name, $post, $basic, $allowance, $ssf]) {
            $staff[] = Db::insert('employees', ['company_id' => $co, 'name' => $name, 'post' => $post, 'phone' => "980000010$i", 'join_date' => NepaliDate::addDays($today, -500 + $i * 40), 'basic' => $basic, 'allowance' => $allowance, 'ssf' => $ssf, 'leave_days' => 18]);
        }
        $bs = NepaliDate::toBs($today);
        $first = NepaliDate::monthRange(...array_slice(NepaliDate::parts($bs), 0, 2))['start'];
        if ($today > NepaliDate::addDays($first, 3)) {
            Db::run('INSERT INTO attendance VALUES (?,?,?,?)', $co, $staff[2], NepaliDate::addDays($first, 1), 'absent');
            Db::run('INSERT INTO attendance VALUES (?,?,?,?)', $co, $staff[1], NepaliDate::addDays($first, 2), 'leave');
        }
        $this->payroll->draft($ctx, substr($bs, 0, 7), $today);
    }
}
