<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Support\Calc;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;

/** Money from customers and to suppliers, and the bills it was matched to. */
class Payments
{
    public const METHODS = ['cash', 'bank', 'cheque', 'esewa', 'khalti', 'fonepay', 'card'];

    public function __construct(private readonly Ledger $ledger) {}

    public function create(Ctx $ctx, array $p): int
    {
        $p += ['tds' => 0, 'cheque_no' => null, 'cheque_bank' => null, 'cheque_date' => null, 'notes' => null, 'allocations' => []];

        return Db::tx(function () use ($ctx, $p) {
            $this->ledger->assertOpen($ctx->co, $p['date']);
            $c = Db::own('contacts', $p['contact_id'], $ctx->co, 'Party');
            $account = Db::own('accounts', $p['account_id'], $ctx->co, 'Bank or cash account');
            if (! in_array($account['subtype'], ['bank', 'cash'], true)) {
                throw new Bad('Pick a bank or cash account');
            }
            if ($p['method'] === 'cheque' && ! $p['cheque_no']) {
                throw new Bad('Enter the cheque number');
            }
            $receipt = $p['type'] === 'receipt';
            $number = $this->ledger->nextNumber($ctx->co, $p['type'], $p['date']);
            $total = $p['amount'] + $p['tds'];
            $row = ['company_id' => $ctx->co, 'type' => $p['type'], 'number' => $number, 'contact_id' => $c['id'], 'account_id' => $account['id'], 'date' => $p['date'], 'amount' => $p['amount'], 'tds' => $p['tds'], 'method' => $p['method'], 'notes' => $p['notes'], 'created_by' => $ctx->uid, 'created_at' => Clock::ms()];
            if ($p['method'] === 'cheque') {
                $row += ['cheque_no' => $p['cheque_no'], 'cheque_bank' => $p['cheque_bank'] ?: ($receipt ? null : $account['bank_name']), 'cheque_date' => $p['cheque_date'] ?: $p['date'], 'cheque_status' => 'pending'];
            }
            $id = Db::insert('payments', $row);
            $sys = fn ($key) => $this->ledger->sys($ctx->co, $key);
            $this->ledger->post($ctx, [
                'date' => $p['date'], 'kind' => $p['type'], 'number' => $number, 'source_id' => $id,
                'narration' => ($receipt ? 'Received from ' : 'Paid to ').$c['name'].($p['cheque_no'] ? ", cheque {$p['cheque_no']}" : ''),
                'lines' => $receipt
                    ? [['account_id' => $account['id'], 'debit' => $p['amount']], ['account_id' => $sys('tds_recv'), 'contact_id' => $c['id'], 'debit' => $p['tds']], ['account_id' => $sys('ar'), 'contact_id' => $c['id'], 'credit' => $total]]
                    : [['account_id' => $sys('ap'), 'contact_id' => $c['id'], 'debit' => $total], ['account_id' => $account['id'], 'credit' => $p['amount']], ['account_id' => $sys('tds_payable'), 'contact_id' => $c['id'], 'credit' => $p['tds']]],
            ]);
            $this->allocate($ctx, ['id' => $id] + $row, $p['allocations']);
            Db::audit($ctx, $receipt ? 'Receipt recorded' : 'Payment recorded', $number);

            return $id;
        });
    }

    private function allocate(Ctx $ctx, array $pay, array $allocations): void
    {
        $types = $pay['type'] === 'receipt' ? ['invoice'] : ['bill', 'expense'];
        $sum = 0;
        $seen = [];
        foreach ($allocations as $a) {
            $d = Db::own('documents', $a['document_id'], $ctx->co, 'That bill');
            if (isset($seen[$d['id']])) {
                throw new Bad('The same bill is listed twice');
            }
            $seen[$d['id']] = true;
            if (! in_array($d['type'], $types, true) || $d['status'] !== 'approved' || $d['contact_id'] !== $pay['contact_id']) {
                throw new Bad('That bill does not belong to this party');
            }
            $due = Db::one('SELECT due FROM doc_due WHERE id=?', $d['id'])['due'];
            if ($a['amount'] > $due) {
                throw new Bad("{$d['number']} has only Rs ".Calc::show($due / 100).' left to pay');
            }
            $sum += $a['amount'];
            Db::run('INSERT INTO allocations (payment_id, document_id, company_id, amount) VALUES (?,?,?,?)', $pay['id'], $d['id'], $ctx->co, $a['amount']);
        }
        if ($sum > $pay['amount'] + $pay['tds']) {
            throw new Bad('More is matched to bills than was paid');
        }
    }

    public function reallocate(Ctx $ctx, int $id, array $allocations): void
    {
        Db::tx(function () use ($ctx, $id, $allocations) {
            $p = Db::own('payments', $id, $ctx->co, 'That payment');
            if ($p['status'] === 'void') {
                throw new Bad('That payment is cancelled');
            }
            Db::run('DELETE FROM allocations WHERE payment_id=?', $id);
            $this->allocate($ctx, $p, $allocations);
            Db::audit($ctx, 'Payment matched to bills', $p['number']);
        });
    }

    public function void(Ctx $ctx, int $id, string $reason, bool $bounced = false): void
    {
        Db::tx(function () use ($ctx, $id, $reason, $bounced) {
            $p = Db::own('payments', $id, $ctx->co, 'That payment');
            if ($p['status'] === 'void') {
                throw new Bad('That payment is already cancelled');
            }
            $j = Db::one('SELECT id FROM journals WHERE company_id=? AND kind=? AND source_id=?', $ctx->co, $p['type'], $id);
            $this->ledger->reverse($ctx, $j['id'], $reason);
            Db::run('DELETE FROM allocations WHERE payment_id=?', $id);
            Db::run("UPDATE payments SET status='void', void_reason=?, cheque_status=CASE WHEN ? THEN 'bounced' ELSE cheque_status END WHERE id=?", $reason, $bounced, $id);
            Db::audit($ctx, $bounced ? 'Cheque bounced' : 'Payment cancelled', "{$p['number']}: $reason");
        });
    }

    public function get(int $co, int $id): array
    {
        $p = Db::own('payments', $id, $co, 'That payment');

        return [
            ...$p, 'contact' => Db::own('contacts', $p['contact_id'], $co), 'account' => Db::own('accounts', $p['account_id'], $co)['name'],
            'allocations' => Db::all('SELECT a.document_id, a.amount, d.number, d.type, d.date, d.payable FROM allocations a JOIN documents d ON d.id=a.document_id WHERE a.payment_id=? AND a.company_id=?', $id, $co),
        ];
    }
}
