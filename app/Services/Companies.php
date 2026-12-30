<?php

namespace App\Services;

use App\Exceptions\Bad;
use App\Support\Access;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Data;
use App\Support\Db;
use App\Support\NepaliDate;
use App\Support\Plans;

/** Starting a business in the app, and what its plan allows. */
class Companies
{
    public function assertSlugFree(?string $slug, int $except = 0): void
    {
        if ($slug && Db::one('SELECT 1 x FROM companies WHERE slug=? AND id<>?', $slug, $except)) {
            throw new Bad('That workspace name is taken. Try another', 409);
        }
    }

    /** Makes the company with its chart of accounts, units and first warehouse. Whoever asks becomes the owner. */
    public function create(Ctx $ctx, array $b): int
    {
        return Db::tx(function () use ($ctx, $b) {
            $this->assertSlugFree($b['slug'] ?? null);
            $off = Access::startWithout($b['industry'] ?? null);
            $id = Db::insert('companies', [
                'name' => $b['name'], 'pan' => $b['pan'] ?? null, 'vat_registered' => (int) ($b['vat_registered'] ?? true), 'address' => $b['address'] ?? null, 'phone' => $b['phone'] ?? null, 'email' => $b['email'] ?? null,
                'industry' => $b['industry'] ?? null, 'start_date' => $b['start_date'] ?? null, 'slug' => $b['slug'] ?? null, 'terms_at' => ($b['agree'] ?? false) ? Clock::ms() : null,
                'features' => $off ? json_encode(array_fill_keys($off, false)) : null,
                'plan' => 'free', 'trial_ends' => NepaliDate::addDays(NepaliDate::today(), Plans::trialDays()), 'created_at' => Clock::ms(),
            ]);
            Db::run('INSERT INTO memberships VALUES (?,?,?)', $id, $ctx->uid, 'owner');
            foreach (Data::get('chart')['accounts'] as $a) {
                Db::insert('accounts', ['company_id' => $id, 'code' => $a[0], 'name' => $a[1], 'type' => $a[2], 'subtype' => $a[3], 'system_key' => $a[4] ?? null]);
            }
            foreach (Data::get('chart')['units'] as [$name, $symbol]) {
                Db::insert('units', ['company_id' => $id, 'name' => $name, 'symbol' => $symbol]);
            }
            Db::insert('warehouses', ['company_id' => $id, 'name' => 'Main warehouse']);
            Db::insert('contacts', ['company_id' => $id, 'kind' => 'customer', 'name' => 'Cash customer']);
            Db::audit($ctx->with($id), 'Company created', $b['name']);

            return $id;
        });
    }

    public function planOf(int $co): array
    {
        $c = Db::one('SELECT plan, trial_ends, paid_until FROM companies WHERE id=?', $co);
        $platform = (bool) Db::one("SELECT 1 x FROM memberships m JOIN users u ON u.id=m.user_id WHERE m.company_id=? AND m.role='owner' AND u.is_platform_admin=1", $co);
        $today = NepaliDate::today();
        $trial = $c['plan'] === 'free' && $c['trial_ends'] >= $today;
        $ended = ! $platform && $c['plan'] !== 'free' && $c['paid_until'] && $c['paid_until'] < $today; // back to Free by itself; nothing is deleted
        $key = $platform || $trial ? 'business' : ($ended ? 'free' : $c['plan']);

        return [
            'key' => $key, 'trial' => $trial && ! $platform, 'trial_ends' => $c['trial_ends'], 'until' => $platform || $c['plan'] === 'free' ? null : $c['paid_until'],
            'ended' => $ended ? Plans::label($c['plan']) : null, ...Plans::all()[$key],
        ];
    }

    /** @return list<string> features the super admin has switched off for this business */
    public function off(int $co): array
    {
        return array_keys(array_filter(Access::choices(Db::one('SELECT features f FROM companies WHERE id=?', $co)['f']), fn ($on) => ! $on));
    }

    /** Stops an action the company does not have, by the super admin's choice or else by its plan. */
    public function require(int $co, string $feature): void
    {
        $choice = Access::choices(Db::one('SELECT features f FROM companies WHERE id=?', $co)['f'])[$feature] ?? null;
        if ($choice === true) {
            return;
        }
        $f = Plans::features()[$feature];
        if ($choice === false) {
            throw new Bad("{$f['label']}: not switched on for this business. Contact support to get it", 402);
        }
        if (! Plans::has($this->planOf($co)['key'], $feature)) {
            throw new Bad("{$f['label']}: part of the ".Plans::label($f['plan']).' plan. See Settings, Subscription', 402);
        }
    }
}
