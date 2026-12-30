<?php

namespace App\Services;

use App\Models\User;
use App\Support\Access;
use App\Support\Db;

/** The signed-in person as the browser knows them. */
class Me
{
    public function __construct(private readonly Companies $companies, private readonly Google $google) {}

    public function show(?User $user): array
    {
        $support = config('khata.support_email');
        if (! $user) {
            return ['signups' => config('khata.signups'), 'support' => $support, 'demo_on' => config('khata.demo'), 'google' => $this->google->on()];
        }

        return [
            'support' => $support, 'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'two_step' => (bool) $user->totp_enabled, 'google' => (bool) $user->google_sub, 'has_password' => $user->hasPassword(),
            'email_verified' => (bool) $user->email_verified, 'recovery_left' => count($user->recovery_codes ?? []), 'platform_admin' => (bool) $user->is_platform_admin, 'demo' => $user->isDemo(),
            'companies' => array_map(function ($c) {
                $rights = $c['report_rights'];
                unset($c['report_rights']);

                return [...$c, 'plan' => $this->companies->planOf($c['id']), 'off' => $this->companies->off($c['id']), 'reports' => Access::reportsFor($c['role'], $rights)];
            }, Db::all('SELECT c.id, c.name, c.pan, c.vat_registered, c.address, c.phone, c.email, c.lock_date, c.invoice_footer, c.suspended, c.industry, c.start_date, c.slug, c.logo, c.pos_sales, c.pos_inclusive, c.print, c.report_rights, m.role FROM companies c JOIN memberships m ON m.company_id=c.id WHERE m.user_id=? ORDER BY c.name', $user->id)),
        ];
    }
}
