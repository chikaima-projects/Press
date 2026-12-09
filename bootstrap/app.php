<?php

use App\Http\ErrorPages;
use App\Http\Middleware\ApplyDesignPreview;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Http\Middleware\EnsureMemberArea;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RedirectMissingPages;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\TrackPageView;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            ApplyDesignPreview::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            RequirePasswordChange::class,
            TrackPageView::class,
            RedirectMissingPages::class,
        ]);

        $middleware->alias([
            'feature' => EnsureFeatureEnabled::class,
            'members' => EnsureMemberArea::class,
        ]);

        $middleware->preventRequestForgery(except: [
            'webhooks/stripe', 'webhooks/paystack',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(fn (Response $response, Throwable $e, Request $request) => ErrorPages::render($response, $e, $request));
    })->create();
