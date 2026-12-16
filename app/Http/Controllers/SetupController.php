<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * One-time setup for hosts without a shell (such as Vercel): runs the
 * migrations and creates the first owner account. Reachable only with the
 * SETUP_TOKEN environment variable, and closed once an owner exists.
 */
class SetupController extends Controller
{
    public function migrate(string $token)
    {
        $this->authorizeToken($token);
        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (\Throwable $e) {
            // Only reachable with the setup token, so the owner can see why setup failed.
            return response('Migration failed: '.get_class($e).': '.$e->getMessage(), 500)
                ->header('Content-Type', 'text/plain');
        }

        return redirect('/setup/'.$token);
    }

    public function show(string $token)
    {
        $this->authorizeToken($token);

        if (User::where('role', 'admin')->exists()) {
            return response('Setup is complete and the database is up to date. You can remove SETUP_TOKEN now.', 200)
                ->header('Content-Type', 'text/plain');
        }

        $csrf = csrf_token();
        $errors = session('errors')?->all() ?? [];
        $errorList = $errors ? '<ul style="color:#b00">'.implode('', array_map(fn ($e) => '<li>'.e($e).'</li>', $errors)).'</ul>' : '';

        return response(<<<HTML
            <!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Lean Fit Gym setup</title>
            <body style="font-family:system-ui;max-width:420px;margin:48px auto;padding:0 16px">
            <h1>Create the owner account</h1>{$errorList}
            <form method="post" style="display:grid;gap:12px">
              <input type="hidden" name="_token" value="{$csrf}">
              <label>Name <input name="name" required maxlength="120" style="width:100%"></label>
              <label>Email <input name="email" type="email" required style="width:100%"></label>
              <label>Password (at least 12 characters) <input name="password" type="password" required minlength="12" maxlength="72" style="width:100%"></label>
              <button>Create owner</button>
            </form></body>
            HTML)->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, string $token)
    {
        $this->authorizeToken($token);
        abort_if(User::where('role', 'admin')->exists(), 403);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:12|max:72',
        ]);
        (new User($data))->forceFill(['role' => 'admin'])->save();

        return to_route('login')->with('success', 'Owner account created. Sign in to continue.');
    }

    private function authorizeToken(string $token): void
    {
        $expected = (string) config('app.setup_token');
        abort_unless($expected !== '' && hash_equals($expected, $token), 404);
    }
}
