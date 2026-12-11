<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\MagicLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Support\Features;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    // Social login (each provider returns 404 unless enabled and configured)
    collect(Features::SOCIAL_PROVIDERS)
        ->each(fn ($provider) => [
            Route::get("login/{$provider}", [AuthenticatedSessionController::class, 'redirectToProvider'])
                ->defaults('provider', $provider)
                ->name("{$provider}.login"),
            Route::get("auth/{$provider}/callback", [AuthenticatedSessionController::class, 'handleProviderCallback'])
                ->defaults('provider', $provider),
        ]);

    // Magic link
    Route::prefix('magic')->name('magic.')->middleware('feature:magic_link')->group(function () {
        Route::get('/login', [MagicLinkController::class, 'create'])->name('login');
        Route::post('/send', [MagicLinkController::class, 'send'])->middleware('throttle:10,1')->name('send');
        Route::get('/verify', [MagicLinkController::class, 'verify'])->name('verify');
        Route::post('/confirm', [MagicLinkController::class, 'confirm'])->name('confirm');
    });

    // Password reset
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class,   'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class,   'store'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});
