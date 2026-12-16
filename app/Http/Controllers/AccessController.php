<?php

namespace App\Http\Controllers;

use App\Gym\Gym;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccessController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($data)) {
            throw ValidationException::withMessages(['email' => 'The sign-in details did not match.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    public function staff(Request $request)
    {
        return view('gym.staff', [
            'users' => User::orderBy('name')->get(),
            'edit' => $request->integer('edit') ? User::findOrFail($request->integer('edit')) : null,
            'members' => DB::table('members')->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function saveStaff(Request $request, ?User $account = null)
    {
        $role = $request->input('role');
        $modules = match ($role) {
            'trainer' => Gym::STAFF,
            'member' => Gym::MEMBER,
            default => [],
        };
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($account?->id)],
            'role' => ['required', Rule::in(['admin', 'trainer', 'member'])],
            'password' => $account ? 'nullable|string|min:12|max:72|confirmed' : 'required|string|min:12|max:72|confirmed',
            'permissions' => 'sometimes|array',
            'permissions.*' => ['string', Rule::in(array_keys($modules))],
            'member_id' => $role === 'member'
                ? ['required', 'integer', 'exists:members,id', Rule::unique('users')->ignore($account?->id)]
                : ['exclude'],
        ]);

        DB::transaction(function () use ($account, $data, $request) {
            $admins = User::where('role', 'admin')->orderBy('id')->lockForUpdate()->pluck('id');
            abort_unless($admins->contains($request->user()->id), 403);
            $account = $account ? User::findOrFail($account->id) : new User;
            if ($account->is($request->user()) && $data['role'] !== 'admin') {
                throw ValidationException::withMessages(['role' => 'Use another administrator account to change your role.']);
            }
            $account->forceFill([
                'name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'],
                'permissions' => $data['permissions'] ?? [], 'member_id' => $data['member_id'] ?? null,
            ]);
            if (! empty($data['password'])) {
                $account->password = $data['password'];
            }
            $account->save();
        }, 3);

        return to_route('staff')->with('notice', 'Account saved.');
    }

    public function settings()
    {
        return view('gym.settings');
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:80', 'timezone' => 'required|timezone', 'currency' => 'required|string|max:8']);
        DB::table('settings')->where('id', 1)->update($data);

        return back()->with('notice', 'Gym settings saved.');
    }

    public function saveProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'current_password' => 'required|current_password',
        ]);
        $user->update(['name' => $data['name'], 'email' => $data['email']]);

        return back()->with('notice', 'Profile saved.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);
        $request->user()->update(['password' => $data['password']]);
        Auth::logoutOtherDevices($data['password']);
        $request->session()->regenerate();

        return back()->with('notice', 'Password changed.');
    }
}
