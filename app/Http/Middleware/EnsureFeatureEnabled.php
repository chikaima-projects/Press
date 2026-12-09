<?php

namespace App\Http\Middleware;

use App\Support\Features;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Responds with 404 when an optional module is switched off, so disabled
 * modules behave as if their routes did not exist.
 *
 * Usage: ->middleware('feature:billing')
 */
class EnsureFeatureEnabled
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        abort_unless(Features::module($module), 404);

        return $next($request);
    }
}
