<?php

namespace App\Http\Controllers;

use App\Gym\Gym;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function home(Request $request)
    {
        $user = $request->user();
        $today = Gym::today()->toDateString();
        if ($user->role === 'admin') {
            return view('gym.home', [
                'memberCount' => Gym::active(DB::table('members'), $today)->count(),
                'checkins' => DB::table('visits')->where('visited_on', $today)->count(),
                'income' => DB::table('ledger')->where('kind', 'income')->whereBetween('posted_on', [Gym::today()->startOfMonth()->toDateString(), $today])->sum('amount'),
                'expiring' => Gym::active(DB::table('members'), $today)->where('ends_on', '<=', Gym::today()->addDays(7)->toDateString())->count(),
                'recent' => DB::table('members')->latest('id')->limit(6)->get(),
                'activity' => collect(range(6, 0))->map(function (int $days) {
                    $day = Gym::today()->subDays($days);

                    return ['label' => $day->format('D'), 'count' => DB::table('visits')->where('visited_on', $day->toDateString())->count()];
                }),
            ]);
        }
        if ($user->role === 'trainer') {
            return view('gym.trainer');
        }

        $member = DB::table('members')->join('plans', 'plans.id', '=', 'members.plan_id')
            ->select('members.*', 'plans.name as plan')->where('members.id', $user->member_id)->first();
        abort_unless($member, 404);

        return view('gym.portal', [
            'member' => $member,
            'chart' => Gym::allows($user, 'progress') ? $this->trend($member->id, Gym::today()->startOfMonth()) : [],
            'payments' => Gym::allows($user, 'payment_history') ? DB::table('payments')->where('member_id', $member->id)->orderByDesc('paid_on')->limit(8)->get() : null,
            'visits' => Gym::allows($user, 'visits') ? DB::table('visits')->where('member_id', $member->id)->latest('visited_on')->limit(8)->get() : null,
            'nextSession' => Gym::allows($user, 'schedule') ? DB::table('training')->join('users', 'users.id', '=', 'training.trainer_id')
                ->where('training.member_id', $member->id)->where('training.day', '>=', $today)->orderBy('training.day')
                ->first(['training.*', 'users.name as trainer']) : null,
        ])->with('today', $today);
    }

    public function members(Request $request)
    {
        $search = $request->string('q')->trim()->toString();
        $query = DB::table('members')->join('plans', 'plans.id', '=', 'members.plan_id')
            ->select('members.*', 'plans.name as plan')->latest('members.id');
        if ($search !== '') {
            $query->where(function ($members) use ($search) {
                $members->whereLike('members.name', '%'.$search.'%')
                    ->orWhereLike('members.email', '%'.$search.'%')
                    ->orWhere('members.code', strtoupper(str_replace([' ', '-'], '', $search)));
            });
        }
        $today = Gym::today()->toDateString();
        match ($request->query('status')) {
            'active' => Gym::active($query, $today),
            'expired' => $query->where('ends_on', '<', $today),
            'upcoming' => $query->where('starts_on', '>', $today),
            default => null,
        };

        return view('gym.members', [
            'members' => $query->paginate(15)->withQueryString(), 'today' => $today,
            'plans' => DB::table('plans')->orderBy('name')->get(),
            'edit' => $request->integer('edit') ? $this->member($request->integer('edit')) : null,
        ]);
    }

    public function saveMember(Request $request, ?int $member = null)
    {
        if ($member !== null) {
            $this->member($member);
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:255', Rule::unique('members')->ignore($member)],
            'phone' => 'nullable|string|max:40', 'plan_id' => 'required|integer|exists:plans,id',
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'nullable|date_format:Y-m-d|after_or_equal:starts_on',
        ]);
        $data['ends_on'] ??= Carbon::parse($data['starts_on'])
            ->addDays(DB::table('plans')->find($data['plan_id'])->days - 1)->toDateString();

        if ($member !== null) {
            DB::table('members')->where('id', $member)->update($data);
        } else {
            $measurement = $request->validate(Gym::measurementRules());
            $today = Gym::today();
            DB::transaction(function () use ($data, $measurement, $today) {
                $id = DB::table('members')->insertGetId($data + ['code' => Gym::code()]);
                DB::table('measurements')->insert($measurement + [
                    'member_id' => $id, 'measured_on' => $today->toDateString(), 'month' => $today->startOfMonth()->toDateString(),
                ]);
            });
        }

        return to_route('members')->with('notice', 'Member saved.');
    }

    public function plans(Request $request)
    {
        return view('gym.plans', [
            'plans' => DB::table('plans')->orderBy('name')->get(),
            'edit' => $request->integer('edit') ? DB::table('plans')->find($request->integer('edit')) : null,
        ]);
    }

    public function savePlan(Request $request, ?int $plan = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('plans')->ignore($plan)],
            'days' => 'required|integer|min:1|max:3650', 'price' => 'required|numeric|decimal:0,2|min:0|max:99999999',
        ]);
        $data['price'] = (int) round($data['price'] * 100);
        if ($plan !== null) {
            abort_unless(DB::table('plans')->find($plan), 404);
            DB::table('plans')->where('id', $plan)->update($data);
        } else {
            DB::table('plans')->insert($data);
        }

        return to_route('plans')->with('notice', 'Plan saved.');
    }

    public function card(Request $request, ?int $member = null)
    {
        if ($member === null) {
            $user = $request->user();
            abort_unless($user->role === 'member' && Gym::allows($user, 'membership'), 403);
            $member = $user->member_id;
        }
        abort_unless($member, 404);

        return response()->view('gym.card', ['member' => $this->member($member)])
            ->header('Cache-Control', 'private, no-store');
    }

    public function progress(Request $request, int $member)
    {
        return response()->view('gym.progress', $this->statement($request, $this->member($member), true))
            ->header('Cache-Control', 'private, no-store');
    }

    public function ownProgress(Request $request, ?string $format = null)
    {
        $user = $request->user();
        abort_unless($user->role === 'member' && Gym::allows($user, 'progress'), 403);
        abort_unless($user->member_id, 404);
        $data = $this->statement($request, $this->member($user->member_id), false);
        if ($format === 'print') {
            return response()->view('gym.statement', $data + ['browserPrint' => true])
                ->header('Cache-Control', 'private, no-store');
        }
        if ($format !== 'pdf') {
            return response()->view('gym.progress', $data)->header('Cache-Control', 'private, no-store');
        }
        $pdf = new Dompdf(new Options(['defaultFont' => 'DejaVu Sans', 'defaultMediaType' => 'print', 'isRemoteEnabled' => false,
            'tempDir' => sys_get_temp_dir(), 'fontCache' => sys_get_temp_dir()]));
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('gym.statement', $data)->render(), 'UTF-8');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="monthly-progress-'.$data['month']->format('Y-m').'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function saveMeasurement(Request $request, int $member)
    {
        $this->member($member);
        $data = $request->validate([
            'measured_on' => 'required|date_format:Y-m-d|before_or_equal:'.Gym::today()->toDateString(),
        ] + Gym::measurementRules());
        $month = Carbon::parse($data['measured_on'])->startOfMonth();
        DB::table('measurements')->upsert([$data + [
            'member_id' => $member, 'month' => $month->toDateString(),
        ]], ['member_id', 'month'], ['measured_on', 'weight', 'height', 'waist', 'notes']);

        return to_route('members.progress', [$member, 'month' => $month->format('Y-m')])->with('notice', 'Monthly measurement saved.');
    }

    private function statement(Request $request, object $member, bool $staff): array
    {
        $today = Gym::today();
        $data = validator(['month' => $request->query('month', $today->format('Y-m'))], [
            'month' => 'required|date_format:Y-m',
        ])->validate();
        abort_if($data['month'] > $today->format('Y-m'), 404);
        $month = Carbon::parse($data['month'].'-01', Gym::settings()->timezone);
        $range = [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()];
        $rows = DB::table('measurements')->where('member_id', $member->id);
        $user = $request->user();

        return [
            'member' => $member, 'today' => $today, 'month' => $month, 'staff' => $staff,
            'current' => (clone $rows)->where('month', $range[0])->first(),
            'previous' => (clone $rows)->where('month', '<', $range[0])->latest('month')->first(),
            'chart' => $this->trend($member->id, $month),
            'payments' => Gym::allows($user, $staff ? 'payments' : 'payment_history')
                ? DB::table('payments')->where('member_id', $member->id)->whereBetween('paid_on', $range)->get() : null,
            'visits' => Gym::allows($user, $staff ? 'checkins' : 'visits')
                ? DB::table('visits')->where('member_id', $member->id)->whereBetween('visited_on', $range)->count() : null,
        ];
    }

    private function trend(int $member, Carbon $through): array
    {
        $start = $through->copy()->subMonths(11);
        $measurements = DB::table('measurements')->where('member_id', $member)
            ->whereBetween('month', [$start->toDateString(), $through->toDateString()])->get()->keyBy('month');

        return array_map(function (int $offset) use ($start, $measurements) {
            $month = $start->copy()->addMonths($offset);
            $measurement = $measurements->get($month->toDateString());

            return ['label' => $month->format('M'), 'month' => $month->format('M Y'), 'weight' => $measurement?->weight, 'waist' => $measurement?->waist];
        }, range(0, 11));
    }

    private function member(int $id): object
    {
        $member = DB::table('members')->find($id);
        abort_unless($member, 404);

        return $member;
    }
}
