<?php

namespace App\Http\Controllers\Books;

use App\Http\Controllers\Controller;
use App\Services\Companies;
use App\Services\Lists;
use App\Services\Payroll;
use App\Support\Ctx;
use App\Support\Field;
use App\Support\Input;
use App\Support\NepaliDate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as Page;
use Symfony\Component\HttpFoundation\Response;

/** Attendance and payroll. Salaries are private, so looking needs the same right as writing. */
class StaffController extends Controller
{
    public function __construct(private readonly Payroll $payroll, private readonly Companies $companies) {}

    // ---------- screens

    public function attendanceScreen(Request $request, Ctx $ctx): Page
    {
        $period = $request->query('period') ?: substr(NepaliDate::toBs($this->today()), 0, 7);

        return Inertia::render('staff/Attendance', ['attendance' => fn () => $this->attendance($request->duplicate(['period' => $period]), $ctx)]);
    }

    public function list(Ctx $ctx): Page
    {
        return Inertia::render('staff/PayrollList', ['list' => fn () => $this->index($ctx)]);
    }

    public function view(Ctx $ctx, Lists $lists, int $id): Page
    {
        return Inertia::render('staff/PayrollView', ['payroll' => fn () => $this->show($ctx, $id), 'accounts' => fn () => $lists->all($ctx, 'accounts', ['active' => 1])]);
    }

    // ---------- attendance

    private function period(array $data): string
    {
        return Input::check($data, ['period' => Field::need('A month', 7, '/^\d{4}-\d{2}$/D', 'Pick a month')])['period'];
    }

    public function attendance(Request $request, Ctx $ctx): array
    {
        $this->allow('accounting.write');

        return $this->payroll->attendance($ctx->co, $this->period($request->query()));
    }

    public function mark(Request $request, Ctx $ctx): Response
    {
        $this->allow('accounting.write');
        $this->companies->require($ctx->co, 'payroll');
        $b = Input::check($request->all(), ['employee_id' => Field::id(), 'date' => Field::date(), 'status' => Field::oneOf(['absent', 'half', 'leave'])->optional()]);
        $this->payroll->mark($ctx, $b['employee_id'], $b['date'], $b['status']);

        return $this->done();
    }

    // ---------- payroll

    public function index(Ctx $ctx): array
    {
        $this->allow('accounting.write');

        return ['rows' => $this->payroll->all($ctx->co)];
    }

    public function show(Ctx $ctx, int $id): array
    {
        $this->allow('accounting.write');

        return $this->payroll->get($ctx->co, $id);
    }

    public function store(Request $request, Ctx $ctx): Response
    {
        $this->allow('accounting.write');
        $this->companies->require($ctx->co, 'payroll');
        $id = $this->payroll->draft($ctx, $this->period($request->all()));

        return $this->done(['id' => $id], "/payroll/$id", 201);
    }

    public function update(Request $request, Ctx $ctx, int $id): Response
    {
        $this->allow('accounting.write');
        $this->companies->require($ctx->co, 'payroll');
        $b = Input::check($request->all(), ['date' => Field::date(), 'slips' => Field::rows(['employee_id' => Field::id(), 'bonus' => Field::money()->default(0), 'advance' => Field::money()->default(0), 'tax' => Field::money()->optional()], 0, 2000)]);
        $this->payroll->save($ctx, $id, $b['date'], $b['slips']);

        return $request->header('X-Inertia') ? $this->done() : response()->json($this->payroll->get($ctx->co, $id));
    }

    public function destroy(Ctx $ctx, int $id): Response
    {
        $this->allow('accounting.write');
        $this->payroll->delete($ctx, $id);

        return $this->done(to: '/payroll');
    }

    public function approve(Ctx $ctx, int $id): Response
    {
        $this->allow('approve');
        $this->companies->require($ctx->co, 'payroll');
        $this->payroll->approve($ctx, $id);

        return $this->done();
    }

    public function pay(Request $request, Ctx $ctx, int $id): Response
    {
        $this->allow('accounting.write');
        $b = Input::check($request->all(), ['account_id' => Field::id(), 'date' => Field::date()]);
        $this->payroll->pay($ctx, $id, $b['account_id'], $b['date']);

        return $this->done();
    }

    public function void(Request $request, Ctx $ctx, int $id): Response
    {
        $this->allow('approve');

        return $this->done(['undone' => $this->payroll->void($ctx, $id, $this->reason($request))]);
    }
}
