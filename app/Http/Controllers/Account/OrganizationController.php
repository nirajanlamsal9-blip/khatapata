<?php

namespace App\Http\Controllers\Account;

use App\Exceptions\Bad;
use App\Http\Controllers\Books\SettingsController;
use App\Http\Controllers\Controller;
use App\Services\Codes;
use App\Services\Companies;
use App\Services\Demo;
use App\Services\Logins;
use App\Services\Me;
use App\Support\Clock;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** Choosing an organization, setting up a new one, and joining one that is already here. */
class OrganizationController extends Controller
{
    public function __construct(private readonly Logins $logins, private readonly Me $me) {}

    public function screen(Request $request): Page
    {
        return Inertia::render('Organizations', ['list' => fn () => $this->index($request), 'ask' => $request->boolean('ask')]);
    }

    /** /w/name opens that organization. */
    public function workspace(Request $request, string $slug): RedirectResponse
    {
        $c = Db::one('SELECT c.id FROM companies c JOIN memberships m ON m.company_id=c.id WHERE c.slug=? AND m.user_id=?', strtolower($slug), $request->user()->id);
        if ($c) {
            $request->session()->put('company', $c['id']);
        }

        return redirect($c ? '/' : '/organizations');
    }

    /** Opens the books of a company the person belongs to. */
    public function open(Request $request, int $id): Response
    {
        Db::one('SELECT 1 x FROM memberships WHERE company_id=? AND user_id=?', $id, $request->user()->id) ?? throw new Bad('Not found', 404);
        $request->session()->put('company', $id);
        $to = (string) $request->input('to', '/');

        return $this->done(to: preg_match('#^/[a-z/]*$#D', $to) ? $to : '/');
    }

    public function store(Request $request, Companies $companies, Demo $demo): Response
    {
        $b = Input::check($request->all(), AuthController::companyFields() + ['sample' => Field::flag()->default(false)]);
        $user = $request->user();
        if (Db::one("SELECT count(*) n FROM memberships WHERE user_id=? AND role='owner'", $user->id)['n'] >= 10) {
            throw new Bad('One login can own up to 10 companies');
        }
        $b['slug'] = $b['slug'] ? strtolower($b['slug']) : null;
        $ctx = $this->logins->ctx($user->id);
        Db::tx(function () use ($ctx, $b, $companies, $demo) {
            $ctx->co = $companies->create($ctx, $b['sample'] ? ['start_date' => null] + $b : $b);
            if ($b['sample']) {
                $demo->fill($ctx);
            }
        });
        $request->session()->put('company', $ctx->co);

        return $this->done(['id' => $ctx->co] + ($request->header('X-Inertia') ? [] : ['me' => $this->me->show($user)]));
    }

    // ---------- invites to me, and my requests to join

    public function index(Request $request): array
    {
        $user = $request->user();

        return [
            'invitations' => $user->email_verified ? Db::all("SELECT l.rowid id, l.role, l.expires_at, c.name company, u.name invited_by FROM links l JOIN companies c ON c.id=l.company_id LEFT JOIN users u ON u.id=l.created_by WHERE l.kind='invite' AND l.email=? COLLATE NOCASE AND l.used_at IS NULL AND l.expires_at>? ORDER BY l.expires_at", $user->email, Clock::ms()) : [],
            'requests' => Db::all('SELECT r.id, r.status, r.created_at, c.name company FROM join_requests r JOIN companies c ON c.id=r.company_id WHERE r.user_id=? ORDER BY r.id DESC', $user->id),
        ];
    }

    private function assertConfirmed(Request $request): void
    {
        if (! $request->user()->email_verified) {
            throw new Bad('Confirm your email first', 403);
        }
    }

    public function confirmEmail(Request $request, Codes $codes): Response
    {
        $user = $request->user();
        if ($user->email_verified) {
            throw new Bad('Your email is already confirmed');
        }

        return $this->done($codes->start('confirm', $user->email, $user->id));
    }

    private function invitation(Request $request, int $id): array
    {
        $this->assertConfirmed($request);

        return Db::one("SELECT * FROM links WHERE rowid=? AND kind='invite' AND email=? COLLATE NOCASE AND used_at IS NULL AND expires_at>?", $id, $request->user()->email, Clock::ms()) ?? throw new Bad('That invite is no longer open', 404);
    }

    public function accept(Request $request, int $id): Response
    {
        $link = $this->invitation($request, $id);
        $user = $request->user();
        Db::tx(fn () => $this->logins->joinByLink($link, $user->id));

        return $this->done(['id' => $link['company_id']] + ($request->header('X-Inertia') ? [] : ['me' => $this->me->show($user)]), '/');
    }

    public function decline(Request $request, int $id): Response
    {
        $link = $this->invitation($request, $id);
        Db::run('DELETE FROM links WHERE token_hash=?', $link['token_hash']);
        Db::audit($this->logins->ctx($request->user()->id, $link['company_id']), 'Declined an invite');

        return $this->done();
    }

    public function ask(Request $request): Response
    {
        $this->assertConfirmed($request);
        $uid = $request->user()->id;
        $code = preg_replace('/[^A-Z0-9]/', '', Str::upper(Input::check($request->all(), ['code' => Field::need('The company code', 20)])['code']));
        $co = Db::one('SELECT id FROM companies WHERE join_code=?', $code)['id'] ?? throw new Bad('No company uses that code. Check it with the owner', 404);
        if (Db::one('SELECT 1 x FROM memberships WHERE company_id=? AND user_id=?', $co, $uid)) {
            throw new Bad('You are already in that company');
        }
        if (Db::one('SELECT 1 x FROM join_requests WHERE company_id=? AND user_id=?', $co, $uid)) {
            throw new Bad('You already asked to join that company');
        }
        Db::insert('join_requests', ['company_id' => $co, 'user_id' => $uid, 'created_at' => Clock::ms()]);
        Db::audit($this->logins->ctx($uid, $co), 'Asked to join');

        return $this->done(status: 201);
    }

    public function withdraw(Request $request, int $id): Response
    {
        Db::run("DELETE FROM join_requests WHERE id=? AND user_id=? AND status='pending'", $id, $request->user()->id);

        return $this->done();
    }

    public function leave(Request $request, int $id): Response
    {
        $user = $request->user();
        $m = Db::one('SELECT role FROM memberships WHERE company_id=? AND user_id=?', $id, $user->id) ?? throw new Bad('Not found', 404);
        if ($m['role'] === 'owner' && Db::one("SELECT count(*) n FROM memberships WHERE company_id=? AND role='owner'", $id)['n'] < 2) {
            throw new Bad('You are the only owner. Make someone else an owner first');
        }
        SettingsController::takeOut($id, $user->id);
        Db::audit($this->logins->ctx($user->id, $id), 'Left the team');

        return $this->done($request->header('X-Inertia') ? [] : $this->me->show($user));
    }
}
