<?php

namespace App\Http\Controllers;

use App\Gym\Gym;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    public function payments()
    {
        return view('gym.payments', [
            'payments' => DB::table('payments')->join('members', 'members.id', '=', 'payments.member_id')
                ->join('ledger', 'ledger.payment_id', '=', 'payments.id')->join('accounts', 'accounts.id', '=', 'ledger.debit_id')
                ->select('payments.*', 'members.name', 'accounts.name as account')->orderByDesc('paid_on')->latest('payments.id')->paginate(15),
            'members' => DB::table('members')->orderBy('name')->get(['id', 'name', 'email']),
            'cash' => $this->cash(),
        ]);
    }

    public function savePayment(Request $request)
    {
        $data = $request->validate([
            'member_id' => 'required|integer|exists:members,id',
            'account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->whereIn('type', ['cash', 'bank'])],
            'amount' => 'required|numeric|decimal:0,2|min:0.01|max:99999999',
            'paid_on' => 'required|date_format:Y-m-d|before_or_equal:'.Gym::today()->toDateString(),
            'method' => ['required', Rule::in(Gym::PAYMENT_METHODS)],
        ]);
        $data['amount'] = (int) round($data['amount'] * 100);
        $account = $data['account_id'] ?? DB::table('accounts')->where('code', $data['method'] === 'Cash' ? 'cash' : 'bank')->value('id');
        unset($data['account_id']);
        DB::transaction(function () use ($data, $account) {
            $payment = DB::table('payments')->insertGetId($data);
            DB::table('ledger')->insert([
                'payment_id' => $payment, 'debit_id' => $account,
                'credit_id' => DB::table('accounts')->where('code', 'membership')->value('id'),
                'kind' => 'income', 'amount' => $data['amount'],
                'posted_on' => $data['paid_on'], 'note' => 'Membership payment',
            ]);
        });

        return back()->with('notice', 'Payment recorded.');
    }

    public function accounts(Request $request)
    {
        $kind = $request->query('kind', 'income');
        abort_unless(is_string($kind) && array_key_exists($kind, Gym::ENTRY_TYPES), 404);

        return view('gym.accounts', [
            'kind' => $kind,
            'accounts' => $this->balances('1900-01-01', Gym::today()->toDateString()),
            'cash' => $this->cash(),
            'categories' => DB::table('accounts')->whereIn('type', $this->category($kind))->orderBy('name')->get(),
            'ledger' => DB::table('ledger')->join('accounts as debit', 'debit.id', '=', 'ledger.debit_id')
                ->join('accounts as credit', 'credit.id', '=', 'ledger.credit_id')
                ->select('ledger.*', 'debit.name as destination', 'credit.name as source')->latest('posted_on')->latest('ledger.id')->paginate(15),
        ]);
    }

    public function saveAccount(Request $request)
    {
        DB::table('accounts')->insert($request->validate([
            'name' => 'required|string|max:80|unique:accounts,name',
            'type' => ['required', Rule::in(array_keys(Gym::ACCOUNT_TYPES))],
        ]));

        return back()->with('notice', 'Account created.');
    }

    public function entry(Request $request)
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Gym::ENTRY_TYPES))],
            'amount' => 'required|numeric|decimal:0,2|min:0.01|max:99999999',
            'posted_on' => 'required|date_format:Y-m-d|before_or_equal:'.Gym::today()->toDateString(),
            'note' => 'nullable|string|max:200',
        ]);
        $account = $request->validate([
            'money' => ['required', 'integer', Rule::exists('accounts', 'id')->whereIn('type', ['cash', 'bank'])],
            'category' => ['required', 'integer', 'different:money', Rule::exists('accounts', 'id')->whereIn('type', $this->category($data['kind']))],
        ]);
        [$debit, $credit] = in_array($data['kind'], ['income', 'contribution'], true)
            ? [$account['money'], $account['category']] : [$account['category'], $account['money']];
        $data['amount'] = (int) round($data['amount'] * 100);
        DB::table('ledger')->insert($data + ['debit_id' => $debit, 'credit_id' => $credit]);

        return back()->with('notice', 'Transaction recorded.');
    }

    public function reports(Request $request, bool $csv = false)
    {
        $today = Gym::today();
        $range = validator($request->only(['from', 'to']) + [
            'from' => $today->copy()->startOfMonth()->toDateString(), 'to' => $today->toDateString(),
        ], ['from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from|before_or_equal:'.$today->toDateString()])->validate();
        $dates = [$range['from'], $range['to']];
        $totals = DB::table('ledger')->whereBetween('posted_on', $dates)
            ->selectRaw('kind, sum(amount) as amount')->groupBy('kind')->pluck('amount', 'kind');
        $sales = DB::table('payments')->whereBetween('paid_on', $dates)
            ->selectRaw('method, count(*) as count, sum(amount) as amount')->groupBy('method')->get();
        $visits = DB::table('visits')->whereBetween('visited_on', $dates);
        $plans = DB::table('plans')->leftJoin('members', 'members.plan_id', '=', 'plans.id')
            ->select('plans.name')
            ->selectRaw('SUM(CASE WHEN members.starts_on BETWEEN ? AND ? THEN 1 ELSE 0 END) AS starts', $dates)
            ->selectRaw('SUM(CASE WHEN members.ends_on BETWEEN ? AND ? THEN 1 ELSE 0 END) AS ends', $dates)
            ->selectRaw('SUM(CASE WHEN members.starts_on <= ? AND members.ends_on >= ? THEN 1 ELSE 0 END) AS active', [$range['to'], $range['to']])
            ->groupBy('plans.id', 'plans.name')->get();
        $categories = DB::table('ledger')->join('accounts', function ($join) {
            $join->on('accounts.id', '=', DB::raw("CASE WHEN ledger.kind = 'income' THEN ledger.credit_id ELSE ledger.debit_id END"));
        })->whereBetween('posted_on', $dates)->whereIn('ledger.kind', ['income', 'expense'])
            ->selectRaw('accounts.name, ledger.kind, SUM(ledger.amount) AS amount')
            ->groupBy('accounts.id', 'accounts.name', 'ledger.kind')->get();
        $metrics = [
            'Membership sales' => (int) $sales->sum('amount'),
            'Total income' => (int) ($totals['income'] ?? 0),
            'Expenses' => (int) ($totals['expense'] ?? 0),
            'Income less expenses' => (int) ($totals['income'] ?? 0) - (int) ($totals['expense'] ?? 0),
            'Owner contributions' => (int) ($totals['contribution'] ?? 0),
            'Owner withdrawals' => (int) ($totals['withdrawal'] ?? 0),
            'Internal transfers' => (int) ($totals['transfer'] ?? 0),
        ];
        $balances = $this->balances(...$dates)->whereIn('type', ['cash', 'bank']);
        $attendance = ['Check-ins' => (clone $visits)->count(), 'Unique visitors' => $visits->distinct()->count('member_id')];

        if ($csv) {
            $currency = Gym::settings()->currency;

            return response()->streamDownload(function () use ($currency, $metrics, $sales, $categories, $balances, $plans, $attendance, $range) {
                $file = fopen('php://output', 'wb');
                $safe = fn ($value) => preg_match('/^[\s\p{C}]*[=+@-]/u', $value) ? "'".$value : $value;
                $write = fn ($metric, $name, $value) => fputcsv($file, [$metric, $safe($name), $value], ',', '"', '');
                fputcsv($file, ['Section', 'Item', 'Value'], ',', '"', '');
                $write('Period', 'From', $range['from']);
                $write('Period', 'To', $range['to']);
                foreach ($metrics as $key => $amount) {
                    $write('Finance', $key, $safe(Gym::money($amount, $currency)));
                }
                foreach ($sales as $sale) {
                    $write('Sales by method', $sale->method, $safe(Gym::money($sale->amount, $currency)));
                }
                foreach ($categories as $item) {
                    $write(ucfirst($item->kind), $item->name, $safe(Gym::money($item->amount, $currency)));
                }
                foreach ($balances as $account) {
                    $write('Opening balance', $account->name, $safe(Gym::money($account->opening, $currency)));
                    $write('Closing balance', $account->name, $safe(Gym::money($account->balance, $currency)));
                }
                foreach ($plans as $plan) {
                    $write('Plan starts', $plan->name, $plan->starts);
                    $write('Plan ends', $plan->name, $plan->ends);
                    $write('Active on end date', $plan->name, $plan->active);
                }
                foreach ($attendance as $label => $count) {
                    $write('Attendance', $label, $count);
                }
                fclose($file);
            }, 'gym-report-'.$range['from'].'-'.$range['to'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('gym.reports', compact('range', 'metrics', 'sales', 'balances', 'plans', 'attendance', 'categories'));
    }

    private function cash()
    {
        return DB::table('accounts')->whereIn('type', ['cash', 'bank'])->orderBy('name')->get();
    }

    private function category(string $kind): array
    {
        return match ($kind) {
            'income' => ['income'], 'expense' => ['expense'], 'transfer' => ['cash', 'bank'],
            default => ['capital'],
        };
    }

    private function balances(string $from, string $to)
    {
        $sides = DB::table('ledger')->selectRaw('debit_id AS account, posted_on, amount')
            ->unionAll(DB::table('ledger')->selectRaw('credit_id AS account, posted_on, -amount AS amount'));

        return DB::table('accounts')->leftJoinSub($sides, 'entry', 'entry.account', '=', 'accounts.id')
            ->select('accounts.id', 'accounts.name', 'accounts.type')
            ->selectRaw("COALESCE(SUM(CASE WHEN entry.posted_on <= ? THEN entry.amount ELSE 0 END), 0)
                * CASE WHEN accounts.type IN ('income','capital') THEN -1 ELSE 1 END AS balance", [$to])
            ->selectRaw('COALESCE(SUM(CASE WHEN entry.posted_on < ? THEN entry.amount ELSE 0 END), 0) AS opening', [$from])
            ->groupBy('accounts.id', 'accounts.name', 'accounts.type')->orderBy('accounts.type')->orderBy('accounts.name')->get();
    }
}
