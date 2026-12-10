<?php

namespace App\Http;

use App\Http\Middleware\HandleInertiaRequests;
use App\Services\Website\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Branded error pages for the website and member area. The admin panel,
 * Livewire and JSON clients keep Laravel's default responses, and server
 * errors keep the detailed debug page while APP_DEBUG is on. Exception
 * details are never passed to the page.
 */
final class ErrorPages
{
    private const STATUSES = [403, 404, 429, 500, 503];

    private const SERVER_ERRORS = [500, 503];

    public static function render(Response $response, Throwable $e, Request $request): Response
    {
        $status = $response->getStatusCode();

        if ($status === 419 && ! $request->expectsJson()) {
            return back()->with('status', __('The page expired. Please try again.'));
        }

        if (! self::applies($status, $request)) {
            return $response;
        }

        try {
            // An address no route matches never ran the Inertia middleware,
            // so its shared props (site, design, auth) are added here.
            if ($request->route() === null) {
                Inertia::share(app(HandleInertiaRequests::class)->share($request));
            }

            $seo = app(Seo::class)->restricted(self::title($status));
            $page = Inertia::render('error', ['status' => $status, 'document_title' => $seo->title()])
                ->withViewData(['seo' => $seo->toArray()])
                ->toResponse($request);
        } catch (Throwable) {
            // Never let the error page hide the original error.
            return $response;
        }

        $page->setStatusCode($status);

        foreach (['Retry-After', 'Allow'] as $header) {
            if ($response->headers->has($header)) {
                $page->headers->set($header, $response->headers->get($header));
            }
        }

        return $page;
    }

    private static function applies(int $status, Request $request): bool
    {
        if (! in_array($status, self::STATUSES, true)) {
            return false;
        }

        if (in_array($status, self::SERVER_ERRORS, true) && config('app.debug')) {
            return false;
        }

        if ($request->is('admin', 'admin/*', 'livewire/*', 'livewire-*/*', 'filament/*', 'webhooks/*', 'api/*')) {
            return false;
        }

        return $request->header('X-Inertia') !== null || ! $request->expectsJson();
    }

    private static function title(int $status): string
    {
        return match ($status) {
            403 => __('Access denied'),
            404 => __('Page not found'),
            429 => __('Too many requests'),
            503 => __('Down for maintenance'),
            default => __('Something went wrong'),
        };
    }
}
