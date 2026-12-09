<?php

namespace App\Http\Middleware;

use App\Services\Analytics\VisitTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Counts public page views in terminate(), after the response is sent, so
 * analytics never slows a page down or breaks it.
 */
class TrackPageView
{
    public function __construct(private readonly VisitTracker $tracker) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if ($this->tracker->shouldTrack($request, $response)) {
                $this->tracker->record($request);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
