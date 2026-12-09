<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Media\PrivateMediaController;
use App\Http\Controllers\Website\BlogController;
use App\Http\Controllers\Website\ContentPasswordController;
use App\Http\Controllers\Website\DesignPreviewController;
use App\Http\Controllers\Website\PageController;
use App\Http\Controllers\Website\PreviewController;
use App\Http\Middleware\EnsureUserIsVerified;
use App\Http\Middleware\MaintenanceModeEnabled;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use STS\FilamentImpersonate\Facades\Impersonation;

Route::get('/', [PageController::class, 'home'])->name('home');

// Public website: blog, preview links and unlocking protected content.
Route::middleware('feature:blog')->prefix('blog')->name('blog.')->group(function () {
    Route::get('/', [BlogController::class, 'index'])->name('index');
    Route::get('category/{slug}', [BlogController::class, 'category'])->name('category');
    Route::get('tag/{slug}', [BlogController::class, 'tag'])->name('tag');
    Route::get('{slug}', [BlogController::class, 'show'])->name('show');
});

Route::get('preview/{token}', PreviewController::class)
    ->middleware('throttle:60,1')
    ->name('website.preview');

// Previewing an unpublished website design (theme, header, footer, menus).
Route::prefix('design-preview')->name('design.preview.')->middleware('throttle:60,1')->group(function () {
    Route::get('start', [DesignPreviewController::class, 'start'])->middleware('auth')->name('start');
    Route::get('exit', [DesignPreviewController::class, 'exit'])->name('exit');
    Route::get('components', [DesignPreviewController::class, 'components'])->name('components');
    Route::get('{token}', [DesignPreviewController::class, 'link'])->name('link');
});

Route::post('unlock/{type}/{id}', ContentPasswordController::class)
    ->whereIn('type', ['page', 'post'])
    ->whereNumber('id')
    ->middleware('throttle:content-password')
    ->name('website.unlock');

Route::get('media/private/{media}', PrivateMediaController::class)
    ->middleware('signed')
    ->name('media.private');

Route::middleware(['auth'])->group(function () {
    // Member dashboard: only while member accounts are switched on.
    Route::middleware([
        'members',
        EnsureUserIsVerified::class,
        MaintenanceModeEnabled::class,
    ])->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
    });

    // Impersonation “leave” (only needs auth)
    Route::get('impersonate/leave', function () {
        if (Impersonation::isImpersonating()) {
            Session::forget('impersonator_id');
            Impersonation::leave();
        } elseif (Session::has('impersonator_id')) {
            $impersonatedId = Auth::id();
            $impersonatorId = Session::pull('impersonator_id');

            Auth::loginUsingId($impersonatorId);

            Log::info('User impersonation stopped.', [
                'impersonator_id' => $impersonatorId,
                'impersonated_id' => $impersonatedId,
            ]);
        }

        return redirect('/admin');
    })->name('impersonate.leave');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';

if (config('billing.enabled')) {
    require __DIR__.'/billing.php';
}

// Pages at /{slug}. Must stay last so it never shadows an application route.
Route::fallback([PageController::class, 'show'])->name('website.page');
