<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')
    ->middleware('auth')
    ->name('home');

Route::middleware(['guest', 'cache.headers:no_store;private;max_age=0'])->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::post('/login/two-factor', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:two-factor-verify')
        ->name('login.two-factor.verify');
    Route::post('/login/two-factor/resend', [TwoFactorChallengeController::class, 'resend'])
        ->middleware('throttle:two-factor-resend')
        ->name('login.two-factor.resend');
    Route::delete('/login/two-factor', [TwoFactorChallengeController::class, 'destroy'])
        ->name('login.two-factor.cancel');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
