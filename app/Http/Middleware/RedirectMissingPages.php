<?php

namespace App\Http\Middleware;

use App\Services\Website\Redirects;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers a would-be 404 with a matching redirect (brief §14.6). Running
 * after the request means live pages and posts always take precedence.
 */
class RedirectMissingPages
{
    public function __construct(private readonly Redirects $redirects) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 404 || ! $request->isMethodSafe()) {
            return $response;
        }

        $match = $this->redirects->find('/'.$request->decodedPath());

        if ($match === null) {
            return $response;
        }

        $this->redirects->recordHit($match['id']);

        $target = $match['destination'];

        // Keep campaign parameters (?utm_source=...) on internal redirects without their own query.
        if (str_starts_with($target, '/') && ! str_contains($target, '?') && $request->getQueryString()) {
            $target .= '?'.$request->getQueryString();
        }

        return redirect()->to($target, $match['status']);
    }
}
