<?php

namespace App\Http\Controllers;

use App\Gym\Gym;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OperationsController extends Controller
{
    public function checkins()
    {
        return view('gym.checkins', [
            'members' => Gym::active(DB::table('members'), Gym::today()->toDateString())->orderBy('name')->get(['id', 'name', 'email']),
            'visits' => DB::table('visits')->join('members', 'members.id', '=', 'visits.member_id')
                ->select('visits.*', 'members.name')->latest('visited_on')->latest('visits.id')->paginate(15),
        ]);
    }

    public function checkMember(Request $request)
    {
        $data = $request->validate(['member_id' => 'required|integer|exists:members,id']);
        $message = $this->record(DB::table('members')->where('id', $data['member_id']), 'staff');

        return back()->with($message ? 'notice' : 'failure', $message ?? 'An active membership is required to check in.');
    }

    public function kiosk(Request $request)
    {
        return view('gym.kiosk', ['scan' => $request->query('method') === 'qr']);
    }

    public function kioskVisit(Request $request, bool $qr = false)
    {
        $input = $request->input($qr ? 'qr_payload' : 'member_code');
        $code = is_string($input) && strlen($input) <= 64 ? strtoupper(str_replace([' ', '-'], '', $input)) : '';
        if ($qr) {
            $code = is_string($input) && str_starts_with($input, 'GYM-CHECKIN:1:') ? substr($input, strlen('GYM-CHECKIN:1:')) : '';
        }
        $message = preg_match('/^[A-HJ-NP-Z2-9]{12}$/D', $code)
            ? $this->record(DB::table('members')->where('code', $code), $qr ? 'qr' : 'id') : null;
        $feedback = $message ?? 'We couldn’t check you in. Check your ID or ask the front desk.';

        return $qr
            ? response()->json(['ok' => $message !== null, 'message' => $feedback], $message ? 200 : 422)
            : to_route('kiosk')->with($message ? 'notice' : 'failure', $feedback);
    }

    private function record($query, string $method): ?string
    {
        $date = Gym::today()->toDateString();

        return DB::transaction(function () use ($query, $date, $method) {
            $id = Gym::active($query, $date)->lockForUpdate()->value('id');
            if (! $id) {
                return null;
            }
            $created = DB::table('visits')->insertOrIgnore([
                'member_id' => $id, 'visited_on' => $date, 'arrived_at' => now('UTC'), 'method' => $method,
            ]);

            return $created ? 'You’re checked in.' : 'You’re already checked in today.';
        }, 3);
    }

    public function training(Request $request)
    {
        $user = $request->user();
        $past = $request->boolean('past');
        $today = Gym::today()->toDateString();
        $query = $this->schedule($user)->join('members', 'members.id', '=', 'training.member_id')
            ->join('users', 'users.id', '=', 'training.trainer_id')
            ->select('training.*', 'members.name as member', 'users.name as trainer');

        return view('gym.training', [
            'sessions' => ($past ? $query->where('day', '<', $today)->latest('day') : $query->where('day', '>=', $today)->orderBy('day'))
                ->orderBy('training.id')->paginate(15)->withQueryString(),
            'members' => $user->role === 'member' ? collect() : DB::table('members')->where('ends_on', '>=', $today)->orderBy('name')->get(['id', 'name']),
            'trainers' => $user->role === 'trainer' ? collect([$user]) : $this->trainers(),
            'today' => $today, 'past' => $past, 'role' => $user->role,
        ]);
    }

    public function scheduleActivity(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'day' => 'required|date_format:Y-m-d|after_or_equal:'.Gym::today()->toDateString(),
            'activity' => 'required|string|max:100',
        ] + ($user->role === 'member' ? [] : ['member_id' => 'required|integer|exists:members,id'])
          + ($user->role === 'trainer' ? [] : ['trainer_id' => 'required|integer|exists:users,id']));
        $member = $user->role === 'member' ? $user->member_id : $data['member_id'];
        $trainer = $user->role === 'trainer' ? $user->id : $data['trainer_id'];
        $activity = Str::squish($data['activity']);
        if ($activity === '' || ! $this->trainers()->contains('id', $trainer)) {
            throw ValidationException::withMessages(['activity' => 'Enter an activity and choose an available trainer.']);
        }
        if (! Gym::active(DB::table('members')->where('id', $member), $data['day'])->exists()) {
            throw ValidationException::withMessages(['day' => 'The member needs an active membership on this date.']);
        }
        $created = DB::table('training')->insertOrIgnore([
            'member_id' => $member, 'trainer_id' => $trainer, 'day' => $data['day'],
            'activity' => $activity, 'activity_key' => Str::lower($activity), 'selected_by' => $user->role,
        ]);

        return back()->with('notice', $created ? 'Session scheduled.' : 'This activity is already scheduled for the member on that day.');
    }

    public function cancel(Request $request, int $session)
    {
        $removed = $this->schedule($request->user())->where('training.id', $session)
            ->where('day', '>=', Gym::today()->toDateString())->delete();
        abort_unless($removed, 404);

        return back()->with('notice', 'Session cancelled.');
    }

    private function trainers()
    {
        return User::where('role', 'trainer')->orderBy('name')->get()->filter(fn (User $user) => Gym::allows($user, 'training'));
    }

    private function schedule(User $user)
    {
        $query = DB::table('training');

        return match ($user->role) {
            'member' => $query->where('training.member_id', $user->member_id),
            'trainer' => $query->where('training.trainer_id', $user->id),
            default => $query,
        };
    }
}
