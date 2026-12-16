<?php

namespace App\Providers;

use App\Gym\Gym;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        View::composer('gym.*', function ($view) {
            $gym = Gym::settings();
            $user = auth()->user();
            $view->with([
                'gym' => $gym,
                'user' => $user,
                'allowed' => fn (string $module) => $user && Gym::allows($user, $module),
                'money' => fn (int $cents) => Gym::money($cents, $gym->currency),
            ]);
        });
    }
}
