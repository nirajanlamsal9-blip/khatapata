<?php

namespace App\Http\Controllers\Books;

use App\Exceptions\Bad;
use App\Http\Controllers\Controller;
use App\Mail\Letter;
use App\Services\Companies;
use App\Services\Logins;
use App\Support\Access;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Data;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use App\Support\Permissions;
use App\Support\Plans;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** Organization, print settings, the team, the plan, and the download of everything. */
class SettingsController extends Controller
{
    private const EXPORT = ['accounts', 'contact_groups', 'contacts', 'categories', 'units', 'warehouses', 'products', 'documents', 'doc_lines', 'doc_costs', 'payments', 'allocations', 'journals', 'journal_lines', 'stock_vouchers', 'stock_moves', 'deals', 'tasks', 'audit_log', 'pos_sales', 'pos_holds', 'boms', 'bom_lines', 'productions', 'work_orders', 'employees', 'attendance', 'payruns', 'payslips'];

    public function __construct(private readonly Companies $companies) {}

    // ---------- screens

    public function teamScreen(Ctx $ctx): Page
    {
        return Inertia::render('settings/Team', ['team' => fn () => $this->team($ctx)]);
    }

    public function subscription(Ctx $ctx): Page
    {
        return Inertia::render('settings/Subscription', ['usage' => fn () => $this->usage($ctx)]);
    }

    // ---------- organization

    /** What the setup form and Organization settings both ask. */
    public static function setupFields(): array
    {
        return ['industry' => Field::oneOf(Data::get('industries'))->optional(), 'start_date' => Field::date()->optional(), 'slug' => Field::text(20, '/^[a-z0-9]{5,20}$/iD', 'Workspace name: 5 to 20 letters or numbers')];
    }

    public function organization(Request $request, Ctx $ctx): Response
    {
        $this->allow('admin');
        $b = Input::check($request->all(), ['name' => Field::need('Business name', 120), 'pan' => Field::pan(), 'vat_registered' => Field::flag(), 'address' => Field::text(300), 'phone' => Field::text(40), 'email' => Field::text(200), 'invoice_footer' => Field::text(500), 'lock_date' => Field::date()->optional()] + self::setupFields());
        $old = Db::one('SELECT lock_date FROM companies WHERE id=?', $ctx->co)['lock_date'];
        if ($b['lock_date'] && $b['lock_date'] > $this->today()) {
            throw new Bad('You can only close dates that have passed');
        }
        $first = Db::one('SELECT min(date) d FROM journals WHERE company_id=?', $ctx->co)['d'];
        if ($b['start_date'] && $first && $first < $b['start_date']) {
            throw new Bad('Entries already exist before that start date. Pick an earlier one');
        }
        $b['slug'] = $b['slug'] ? strtolower($b['slug']) : null;
        $this->companies->assertSlugFree($b['slug'], $ctx->co);
        Db::update('companies', $ctx->co, Input::row($b));
        if ($old !== $b['lock_date']) {
            Db::audit($ctx, $b['lock_date'] ? 'Books closed' : 'Books reopened', $b['lock_date'] ?? "was $old");
        }
        Db::audit($ctx, 'Organization changed');

        return $this->done();
    }

    /** How bills print. The choices are in resources/data/print.json. */
    public function print(Request $request, Ctx $ctx): Response
    {
        $this->allow('admin');
        $print = Data::get('print');
        $flags = array_fill_keys(array_keys(array_filter($print['defaults'], is_bool(...))), Field::flag());
        $b = Input::check($request->all(), $flags + [
            'template' => Field::oneOf(array_keys($print['templates'])), 'paper' => Field::oneOf(['a4', 'a5']), 'color' => Field::need('A colour', 7, '/^#[0-9a-f]{6}$/iD', 'Pick a colour'), 'heading' => Field::oneOf($print['headings']), 'copies' => Field::whole(1, 3),
            'dates' => Field::oneOf(['both', 'BS', 'AD']), 'terms' => Field::text(1000)->default(''), 'bank' => Field::text(300)->default(''), 'receipt' => Field::oneOf(['80', '58']),
        ]);
        Db::update('companies', $ctx->co, ['print' => json_encode($b, JSON_UNESCAPED_UNICODE)]);
        Db::audit($ctx, 'Invoice settings changed');

        return $this->done();
    }

    // ---------- team

    /** What people type to ask to join. Made the first time an admin looks. */
    private function joinCode(int $co): string
    {
        $have = Db::one('SELECT join_code c FROM companies WHERE id=?', $co)['c'];
        if (! $have) {
            $have = implode('', array_map(fn ($b) => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[ord($b) & 31], str_split(random_bytes(8))));
            Db::update('companies', $co, ['join_code' => $have]);
        }

        return $have;
    }

    public function team(Ctx $ctx): array
    {
        $this->allow('admin');
        $co = $ctx->co;
        $saved = Db::one('SELECT report_rights r FROM companies WHERE id=?', $co)['r'];

        return [
            'code' => $this->joinCode($co),
            'rights' => array_combine(Access::limited(), array_map(fn ($r) => Access::reportsFor($r, $saved), Access::limited())),
            'requests' => Db::all("SELECT r.id, r.created_at, u.name, u.email FROM join_requests r JOIN users u ON u.id=r.user_id WHERE r.company_id=? AND r.status='pending' ORDER BY r.id", $co),
            'members' => Db::all('SELECT u.id, u.name, u.email, m.role, u.last_login_at, u.totp_enabled two_step FROM memberships m JOIN users u ON u.id=m.user_id WHERE m.company_id=? ORDER BY u.name', $co),
            'invites' => Db::all("SELECT rowid id, email, role, expires_at FROM links WHERE kind='invite' AND company_id=? AND used_at IS NULL AND expires_at>?", $co, Clock::ms()),
        ];
    }

    /** Which report groups accountants and viewers may open. */
    public function reportRights(Request $request, Ctx $ctx): Response
    {
        $this->allow('admin');
        $b = Input::check($request->all(), array_map(fn () => Field::many(array_keys(Access::groups())), array_flip(Access::limited())));
        Db::update('companies', $ctx->co, ['report_rights' => json_encode($b)]);
        Db::audit($ctx, 'Report access changed', implode('. ', array_map(fn ($r) => Permissions::label($r).': '.(implode(', ', array_map(fn ($g) => Access::groups()[$g][0], $b[$r])) ?: 'none'), array_keys($b))));

        return $this->done();
    }

    private function mayGive(Ctx $ctx, string $role): void
    {
        if ($role === 'owner' && ! $ctx->can('owner')) {
            throw new Bad('Only an owner can add another owner', 403);
        }
        if ($role !== 'accountant') { // every plan may add an accountant
            $this->companies->require($ctx->co, 'team');
        }
    }

    public function invite(Request $request, Ctx $ctx, Logins $logins): Response
    {
        $this->allow('admin');
        $b = Input::check($request->all(), ['email' => Field::email(), 'role' => Field::role()]);
        $co = $ctx->co;
        if ($b['role'] === 'owner' && ! $ctx->can('owner')) {
            throw new Bad('Only an owner can add another owner', 403);
        }
        if (Db::one('SELECT 1 x FROM memberships m JOIN users u ON u.id=m.user_id WHERE m.company_id=? AND u.email=?', $co, $b['email'])) {
            throw new Bad('That person is already on the team', 409);
        }
        $this->mayGive($ctx, $b['role']);
        Db::run("DELETE FROM links WHERE kind='invite' AND company_id=? AND (email=? OR expires_at<?)", $co, $b['email'], Clock::ms());
        $link = $logins->makeLink('invite', ['company_id' => $co, 'email' => $b['email'], 'role' => $b['role'], 'created_by' => $ctx->uid], 7 * 86400_000);
        Db::audit($ctx, 'Invited', "{$b['email']} as {$b['role']}");
        $sent = Letter::invite(Db::one('SELECT name FROM companies WHERE id=?', $co)['name'], $request->user()->name, Permissions::label($b['role']), $link)->sendTo($b['email']);

        return $this->done(['link' => $link, 'emailed' => $sent], status: 201);
    }

    public function dropInvite(Ctx $ctx, int $id): Response
    {
        $this->allow('admin');
        Db::run("DELETE FROM links WHERE rowid=? AND company_id=? AND kind='invite'", $id, $ctx->co);
        Db::audit($ctx, 'Invite withdrawn');

        return $this->done();
    }

    private function asked(Ctx $ctx, int $id): array
    {
        $this->allow('admin');

        return Db::one("SELECT r.*, u.email FROM join_requests r JOIN users u ON u.id=r.user_id WHERE r.id=? AND r.company_id=? AND r.status='pending'", $id, $ctx->co) ?? throw new Bad('That request is no longer open', 404);
    }

    public function acceptRequest(Request $request, Ctx $ctx, int $id): Response
    {
        $r = $this->asked($ctx, $id);
        ['role' => $role] = Input::check($request->all(), ['role' => Field::role()]);
        $this->mayGive($ctx, $role);
        Db::tx(function () use ($ctx, $r, $role) {
            Db::run('INSERT INTO memberships VALUES (?,?,?) ON CONFLICT DO NOTHING', $ctx->co, $r['user_id'], $role);
            Db::run('DELETE FROM join_requests WHERE id=?', $r['id']);
        });
        Db::audit($ctx, 'Request to join accepted', "{$r['email']} as $role");
        $name = Db::one('SELECT name FROM companies WHERE id=?', $ctx->co)['name'];
        defer(fn () => Letter::joined($name)->sendTo($r['email']));

        return $this->done();
    }

    public function declineRequest(Ctx $ctx, int $id): Response
    {
        $r = $this->asked($ctx, $id);
        Db::run("UPDATE join_requests SET status='declined' WHERE id=?", $id);
        Db::audit($ctx, 'Request to join declined', $r['email']);

        return $this->done();
    }

    private function member(Ctx $ctx, int $id): array
    {
        $this->allow('admin');
        $m = Db::one('SELECT m.*, u.email FROM memberships m JOIN users u ON u.id=m.user_id WHERE m.company_id=? AND m.user_id=?', $ctx->co, $id) ?? throw new Bad('Not found', 404);
        if ($m['role'] === 'owner' && ! $ctx->can('owner')) {
            throw new Bad('Only an owner can change another owner', 403);
        }

        return $m;
    }

    private function keepOwner(Ctx $ctx, array $m, ?string $next = null): void
    {
        if ($m['role'] === 'owner' && $next !== 'owner' && Db::one("SELECT count(*) n FROM memberships WHERE company_id=? AND role='owner'", $ctx->co)['n'] < 2) {
            throw new Bad('A company needs at least one owner');
        }
    }

    public function changeRole(Request $request, Ctx $ctx, int $id): Response
    {
        $m = $this->member($ctx, $id);
        ['role' => $role] = Input::check($request->all(), ['role' => Field::role()]);
        if ($role === 'owner' && ! $ctx->can('owner')) {
            throw new Bad('Only an owner can add another owner', 403);
        }
        if ($role !== 'accountant' && $m['role'] === 'accountant') { // the free accountant login stays an accountant
            $this->companies->require($ctx->co, 'team');
        }
        $this->keepOwner($ctx, $m, $role);
        Db::run('UPDATE memberships SET role=? WHERE company_id=? AND user_id=?', $role, $ctx->co, $id);
        Db::audit($ctx, 'Role changed', "{$m['email']}: $role");

        return $this->done();
    }

    /** Takes a person out of a company. What they entered stays. */
    public static function takeOut(int $co, int $uid): void
    {
        Db::tx(function () use ($co, $uid) {
            Db::run('UPDATE deals SET assignee_id=NULL WHERE company_id=? AND assignee_id=?', $co, $uid);
            Db::run('UPDATE tasks SET assignee_id=NULL WHERE company_id=? AND assignee_id=?', $co, $uid);
            Db::run('DELETE FROM memberships WHERE company_id=? AND user_id=?', $co, $uid);
        });
    }

    public function removeMember(Ctx $ctx, int $id): Response
    {
        $m = $this->member($ctx, $id);
        $this->keepOwner($ctx, $m);
        self::takeOut($ctx->co, $id);
        Db::audit($ctx, 'Removed from team', $m['email']);

        return $this->done();
    }

    // ---------- plan and data

    /** An owner asks for a plan. The super admin sees it on the Subscriptions page and gets an email. */
    public function askPlan(Request $request, Ctx $ctx): Response
    {
        $this->allow('admin');
        ['plan' => $plan] = Input::check($request->all(), ['plan' => Field::oneOf(Plans::paid())]);
        $c = Db::one('SELECT name, wanted_plan FROM companies WHERE id=?', $ctx->co);
        if ($c['wanted_plan'] !== $plan) {
            Db::update('companies', $ctx->co, ['wanted_plan' => $plan]);
            Db::audit($ctx, 'Asked for a plan', Plans::label($plan));
            if ($boss = config('khata.super_admin')) {
                $from = $request->user()->email;
                defer(fn () => Letter::wantsPlan($c['name'], Plans::label($plan), $from)->sendTo($boss));
            }
        }

        return $this->done();
    }

    public function usage(Ctx $ctx): array
    {
        return [
            'plan' => $this->companies->planOf($ctx->co), 'off' => $this->companies->off($ctx->co), 'wanted' => Db::one('SELECT wanted_plan w FROM companies WHERE id=?', $ctx->co)['w'],
            'storage' => Db::one('SELECT coalesce(sum(size),0) n FROM files WHERE company_id=?', $ctx->co)['n'],
        ];
    }

    /** Everything this company owns, in one JSON file. */
    public function export(Ctx $ctx): Response
    {
        $this->allow('owner');
        Db::audit($ctx, 'Full backup downloaded');
        $company = array_diff_key(Db::one('SELECT * FROM companies WHERE id=?', $ctx->co), ['id' => 1]);
        $tables = array_combine(self::EXPORT, array_map(fn ($t) => Db::all("SELECT * FROM $t WHERE company_id=?", $ctx->co), self::EXPORT));

        return response()->json(['app' => 'Khatapataapp', 'version' => 1, 'exported' => now()->toIso8601ZuluString('millisecond'), 'company' => $company, ...$tables], headers: ['Content-Disposition' => 'attachment; filename="khatapata-backup-'.$this->today().'.json"'], options: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
