<?php

namespace App\Http\Middleware;

use App\Gym\Gym;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GymAccess
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();
        $permitted = match ($module) {
            'admin' => $user->role === 'admin',
            'schedule' => $user->role === 'member' ? Gym::allows($user, 'schedule') : Gym::allows($user, 'training'),
            default => Gym::allows($user, $module),
        };
        abort_unless($permitted, 403);

        return $next($request);
    }
}
