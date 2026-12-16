<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\SetupController;
use App\Http\Middleware\GymAccess;
use Illuminate\Support\Facades\Route;

// Runs before the sessions and cache tables exist, so it skips the session and CSRF middleware.
Route::get('/setup/{token}/migrate', [SetupController::class, 'migrate'])->withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\Session\Middleware\AuthenticateSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
]);
Route::get('/setup/{token}', [SetupController::class, 'show'])->middleware('throttle:10,1');
Route::post('/setup/{token}', [SetupController::class, 'store'])->middleware('throttle:5,1');

Route::get('/login', fn () => response()->view('gym.login')->header('Cache-Control', 'private, no-store'))
    ->middleware('guest')->name('login');
Route::post('/login', [AccessController::class, 'login'])->middleware(['guest', 'throttle:8,1']);
Route::get('/member-check-in', [OperationsController::class, 'kiosk'])->name('kiosk');
Route::post('/member-check-in', [OperationsController::class, 'kioskVisit'])->middleware('throttle:60,1,kiosk')->name('kiosk.id');
Route::post('/member-check-in/qr', [OperationsController::class, 'kioskVisit'])->defaults('qr', true)->middleware('throttle:60,1,kiosk')->name('kiosk.qr');

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/', [MemberController::class, 'home'])->name('home');
    Route::get('/dashboard', fn () => to_route('home'))->name('dashboard');
    Route::post('/logout', [AccessController::class, 'logout'])->name('logout');
    Route::view('/my-account', 'gym.profile')->name('profile');
    Route::put('/my-account', [AccessController::class, 'saveProfile'])->middleware('throttle:8,1')->name('profile.details');
    Route::post('/my-account', [AccessController::class, 'password'])->middleware('throttle:8,1')->name('profile.save');

    Route::middleware(GymAccess::class.':admin')->controller(AccessController::class)->group(function () {
        Route::get('/staff', 'staff')->name('staff');
        Route::post('/staff', 'saveStaff')->name('staff.store');
        Route::put('/staff/{account}', 'saveStaff')->name('staff.update');
        Route::get('/settings', 'settings')->name('settings');
        Route::post('/settings', 'saveSettings')->name('settings.save');
    });

    Route::middleware(GymAccess::class.':members')->controller(MemberController::class)->group(function () {
        Route::get('/members', 'members')->name('members');
        Route::post('/members', 'saveMember')->name('members.store');
        Route::put('/members/{member}', 'saveMember')->name('members.update');
        Route::get('/members/{member}/card', 'card')->name('members.card');
        Route::get('/members/{member}/progress', 'progress')->name('members.progress');
        Route::post('/members/{member}/progress', 'saveMeasurement')->name('members.measurement');
    });

    Route::middleware(GymAccess::class.':plans')->controller(MemberController::class)->group(function () {
        Route::get('/memberships', 'plans')->name('plans');
        Route::post('/memberships', 'savePlan')->name('plans.store');
        Route::put('/memberships/{plan}', 'savePlan')->name('plans.update');
    });

    Route::get('/my-membership/card', [MemberController::class, 'card'])->name('member.card');
    Route::get('/my-membership/progress/{format?}', [MemberController::class, 'ownProgress'])
        ->whereIn('format', ['print', 'pdf'])->name('member.progress');

    Route::middleware(GymAccess::class.':checkins')->controller(OperationsController::class)->group(function () {
        Route::get('/check-ins', 'checkins')->name('checkins');
        Route::post('/check-ins', 'checkMember')->name('checkins.store');
    });
    Route::middleware(GymAccess::class.':schedule')->controller(OperationsController::class)->group(function () {
        Route::get('/training', 'training')->name('training');
        Route::post('/training', 'scheduleActivity')->name('training.store');
        Route::delete('/training/{session}', 'cancel')->name('training.cancel');
    });

    Route::middleware(GymAccess::class.':payments')->controller(FinanceController::class)->group(function () {
        Route::get('/payments', 'payments')->name('payments');
        Route::post('/payments', 'savePayment')->name('payments.store');
    });
    Route::middleware(GymAccess::class.':accounts')->controller(FinanceController::class)->group(function () {
        Route::get('/accounts', 'accounts')->name('accounts');
        Route::post('/accounts', 'saveAccount')->name('accounts.store');
        Route::post('/accounts/transactions', 'entry')->name('accounts.entry');
    });
    Route::middleware(GymAccess::class.':reports')->controller(FinanceController::class)->group(function () {
        Route::get('/reports', 'reports')->name('reports');
        Route::get('/reports/export', 'reports')->defaults('csv', true)->name('reports.export');
    });
});
