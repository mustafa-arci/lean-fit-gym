<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('gym:create-admin {email}', function () {
    $data = [
        'name' => $this->ask('Administrator name'),
        'email' => $this->argument('email'),
        'password' => $this->secret('Password (at least 12 characters)'),
    ];
    $validator = Validator::make($data, [
        'name' => 'required|string|max:120', 'email' => 'required|email|unique:users,email',
        'password' => 'required|string|min:12|max:72',
    ]);
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }
    (new User($data))->forceFill(['role' => 'admin'])->save();
    $this->info('Administrator created.');
})->purpose('Create a Lean Fit Gym owner sign-in');
