<?php

namespace App\Http\Controllers;

use App\Exceptions\Bad;
use App\Models\Post;
use App\Models\User;
use App\Services\Assistant;
use App\Services\Google;
use App\Services\Logins;
use App\Support\Access;
use App\Support\Clock;
use App\Support\Ctx;
use App\Support\Db;
use App\Support\Field;
use App\Support\Input;
use App\Support\Plans;
use App\Support\Site;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** For the super admin, who runs Khatapataapp as a service: every business, its people, its plan, payments and features. Never its books. */
class PlatformController extends Controller
{
    public function __construct(private readonly Assistant $assistant, private readonly Google $google) {}

    public function screen(): Page
    {
        return Inertia::render('super/Super', ['companies' => fn () => $this->companies(), 'people' => fn () => $this->people(), 'posts' => fn () => $this->posts(), 'assistant' => fn () => $this->assistant->settings(), 'google' => fn () => $this->google->settings()]);
    }

    private function ctx(?int $co = null): Ctx
    {
        return new Ctx($co, request()->user()->id, request()->ip());
    }

    // ---------- businesses and people

    public function companies(): array
    {
        $people = $paid = [];
        foreach (Db::all("SELECT m.company_id co, m.role, u.name, u.email, u.last_login_at, u.is_platform_admin boss FROM memberships m JOIN users u ON u.id=m.user_id ORDER BY m.role<>'owner', u.name") as $p) {
            $people[$p['co']][] = $p;
        }
        foreach (Db::all('SELECT id, company_id, plan, from_date, to_date, amount, method, note, cancelled, created_at FROM subscription_payments ORDER BY id DESC') as $p) {
            $paid[$p['company_id']][] = array_diff_key($p, ['company_id' => 1]);
        }

        return array_map(function ($c) use ($people, $paid) {
            $p = $people[$c['id']] ?? [];
            $owners = array_values(array_filter($p, fn ($x) => $x['role'] === 'owner'));

            return [...$c, 'features' => (object) Access::choices($c['features']), 'without' => Access::startWithout($c['industry']), 'people' => array_map(fn ($x) => array_diff_key($x, ['co' => 1, 'boss' => 1]), $p), 'owner' => $owners[0]['email'] ?? null, 'users' => count($p), 'payments' => $paid[$c['id']] ?? [], 'mine' => (bool) array_filter($owners, fn ($x) => $x['boss'])];
        }, Db::all("SELECT c.id, c.name, c.pan, c.phone, c.industry, c.plan, c.trial_ends, c.paid_until, c.wanted_plan, c.suspended, c.created_at, c.features, (SELECT count(*) FROM documents WHERE company_id=c.id AND type='invoice' AND status='approved') invoices FROM companies c ORDER BY c.id DESC"));
    }

    public function people(): array
    {
        $in = [];
        foreach (Db::all('SELECT m.user_id id, m.role, c.id co, c.name FROM memberships m JOIN companies c ON c.id=m.company_id ORDER BY c.name') as $m) {
            $in[$m['id']][] = array_diff_key($m, ['id' => 1]);
        }

        return array_map(fn ($u) => [...$u, 'companies' => $in[$u['id']] ?? []], Db::all('SELECT id, name, email, email_verified, created_at, last_login_at FROM users ORDER BY id DESC'));
    }

    public function updateCompany(Request $request, int $id): Response
    {
        $b = Input::check($request->all(), ['plan' => Field::oneOf(array_keys(Plans::all())), 'trial_ends' => Field::date(), 'paid_until' => Field::date()->optional(), 'suspended' => Field::flag()]);
        $c = Db::one('SELECT features, paid_until FROM companies WHERE id=?', $id) ?? throw new Bad('Not found', 404);
        $chosen = $request->input('features');
        if ($chosen !== null && (! is_array($chosen) || array_diff_key($chosen, Plans::features()) || array_filter($chosen, fn ($v) => ! is_bool($v)))) {
            throw new Bad('Check features');
        }
        $features = $chosen === null ? $c['features'] : json_encode((object) $chosen);
        Db::update('companies', $id, ['plan' => $b['plan'], 'trial_ends' => $b['trial_ends'], 'paid_until' => $b['plan'] === 'free' ? null : ($request->has('paid_until') ? $b['paid_until'] : $c['paid_until']), 'suspended' => (int) $b['suspended'], 'features' => $features]);
        $say = fn (bool $on) => implode(', ', array_keys(array_filter($chosen ?? [], fn ($v) => $v === $on))) ?: 'none';
        Db::audit($this->ctx($id), 'Subscription changed', Plans::label($b['plan']).($b['suspended'] ? ', paused' : ''));
        if ($features !== $c['features']) {
            Db::audit($this->ctx($id), 'Features changed', "Switched off: {$say(false)}. Added: {$say(true)}");
        }

        return $this->done();
    }

    public function resetLink(Request $request, Logins $logins): Response
    {
        $user = User::firstWhere('email', Input::check($request->all(), ['email' => Field::email()])['email']) ?? throw new Bad('No account uses that email', 404);
        $link = $logins->makeLink('reset', ['user_id' => $user->id, 'created_by' => $request->user()->id], 3600_000);
        Db::audit($logins->ctx($user->id), 'Password reset link created');

        return $this->done(['link' => $link]);
    }

    // ---------- subscriptions

    /** A business paid: note the money, start or lengthen its plan. */
    public function pay(Request $request, int $id): Response
    {
        $b = Input::check($request->all(), ['plan' => Field::oneOf(Plans::paid()), 'from_date' => Field::date(), 'to_date' => Field::date(), 'amount' => Field::money(), 'method' => Field::oneOf(['cash', 'bank', 'esewa', 'khalti', 'fonepay', 'cheque', 'free']), 'note' => Field::text(200)]);
        if ($b['to_date'] < $b['from_date']) {
            throw new Bad('The end date is before the start date');
        }
        Db::tx(function () use ($b, $id, $request) {
            $c = Db::one('SELECT plan, paid_until FROM companies WHERE id=?', $id) ?? throw new Bad('Not found', 404);
            Db::insert('subscription_payments', $b + ['company_id' => $id, 'before_plan' => $c['plan'], 'before_until' => $c['paid_until'], 'created_by' => $request->user()->id, 'created_at' => Clock::ms()]);
            Db::update('companies', $id, ['plan' => $b['plan'], 'paid_until' => $b['to_date'], 'wanted_plan' => null]);
            Db::audit($this->ctx($id), 'Subscription renewed', Plans::label($b['plan'])." until {$b['to_date']}");
        });

        return $this->done(status: 201);
    }

    /** Undo the newest payment, typed by mistake: the plan and end date go back to what they were. */
    public function cancelPayment(int $id): Response
    {
        Db::tx(function () use ($id) {
            $p = Db::one('SELECT * FROM subscription_payments WHERE id=? AND cancelled=0', $id) ?? throw new Bad('Not found', 404);
            if (Db::one('SELECT 1 x FROM subscription_payments WHERE company_id=? AND cancelled=0 AND id>?', $p['company_id'], $id)) {
                throw new Bad('Cancel the newer payment first');
            }
            Db::update('subscription_payments', $id, ['cancelled' => 1]);
            Db::update('companies', $p['company_id'], ['plan' => $p['before_plan'], 'paid_until' => $p['before_until']]);
            Db::audit($this->ctx($p['company_id']), 'Subscription payment cancelled', Plans::label($p['plan']));
        });

        return $this->done();
    }

    public function dropRequest(int $id): Response
    {
        Db::update('companies', $id, ['wanted_plan' => null]);

        return $this->done();
    }

    // ---------- the helper and Google log in

    public function assistantSettings(): Response
    {
        return response()->json($this->assistant->settings());
    }

    public function saveAssistant(Request $request): Response
    {
        $b = Input::check($request->all(), ['key' => Field::text(300, '/^\S*$/D', 'That does not look like an API key'), 'on' => Field::flag(), 'limit' => Field::whole(0, 100000)]);
        if ($b['key']) {
            try {
                $this->assistant->askClaude($b['key'], [['role' => 'user', 'text' => 'Say hello in one short sentence.']], false);
            } catch (Throwable $e) {
                throw new Bad($e instanceof RuntimeException && $e->getCode() === 401 ? 'Anthropic did not accept this key. Copy it again' : "The key could not be tested: {$e->getMessage()}");
            }
        }
        $this->assistant->save($b['key'], $b['on'], $b['limit']);
        Db::audit($this->ctx(), 'AI helper changed', $b['on'] ? 'On' : 'Off');

        return $this->done($this->assistant->settings());
    }

    public function forgetAssistantKey(): Response
    {
        $this->assistant->forgetKey();
        Db::audit($this->ctx(), 'AI key removed');

        return $this->done($this->assistant->settings());
    }

    public function googleSettings(): Response
    {
        return response()->json($this->google->settings());
    }

    public function saveGoogle(Request $request): Response
    {
        $b = Input::check($request->all(), ['id' => Field::need('The client ID', 200, '/^[\w.-]+\.apps\.googleusercontent\.com$/D', 'The client ID ends in .apps.googleusercontent.com'), 'secret' => Field::text(200, '/^\S*$/D', 'The client secret has no spaces'), 'on' => Field::flag()]);
        $this->google->save($b['id'], $b['secret'], $b['on']);
        Db::audit($this->ctx(), 'Google log in changed', $b['on'] ? 'On' : 'Off');

        return $this->done($this->google->settings());
    }

    public function forgetGoogle(): Response
    {
        Site::forget('google');
        Db::audit($this->ctx(), 'Google log in removed');

        return $this->done($this->google->settings());
    }

    // ---------- the public blog

    public function posts(): array
    {
        return Post::orderByDesc('created_at')->get()->toArray();
    }

    private function readPost(Request $request): array
    {
        return Input::row(Input::check($request->all(), ['title' => Field::need('Title', 140), 'summary' => Field::need('Short text', 240), 'body' => Field::need('Article', 30000), 'look' => Field::whole(0, 5), 'live' => Field::flag()]));
    }

    public function storePost(Request $request): Response
    {
        $b = $this->readPost($request);
        $base = $slug = substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($b['title'])), '-'), 0, 60) ?: 'article';
        for ($n = 2; Post::where('slug', $slug)->exists(); $n++) {
            $slug = "$base-$n";
        }

        return $this->done(['id' => Post::create($b + ['slug' => $slug, 'created_at' => Clock::ms(), 'updated_at' => Clock::ms()])->id], status: 201);
    }

    public function updatePost(Request $request, int $id): Response
    {
        $b = $this->readPost($request);
        if (! Post::where('id', $id)->update($b + ['updated_at' => Clock::ms()])) {
            throw new Bad('Not found', 404);
        }

        return $this->done();
    }

    public function destroyPost(int $id): Response
    {
        return Post::where('id', $id)->delete() ? $this->done() : throw new Bad('Not found', 404);
    }
}
