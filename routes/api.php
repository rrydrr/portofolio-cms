<?php

use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Middleware\VerifyPortfolioHmac;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware([VerifyPortfolioHmac::class, 'throttle:60,1'])
    ->group(function (): void {
        Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('/projects/{project:slug}', [ProjectController::class, 'show'])->name('projects.show');
    });
