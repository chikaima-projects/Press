<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Models\User;
use App\Support\Features;
use App\Support\ImpersonationSession;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces maintenance-mode access rules for incoming requests.
 */
class MaintenanceModeEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $maintenanceModeEnabled = Setting::getBooleanValue('features.maintenance_mode', false);
        $user = auth()->user();
        $impersonator = ImpersonationSession::impersonator() ?? $user;

        if (! $maintenanceModeEnabled) {
            return $next($request);
        }

        if ($impersonator && $impersonator->can('byPassMaintenanceRole', User::class)) {
            return $next($request);
        }

        // Rendered through Inertia so the page gets the shared data (site
        // name, features...) its layout needs; without it the page was blank.
        return Inertia::render('auth/maintenance', [
            'message' => Features::maintenanceMessage(),
        ])->toResponse($request)->setStatusCode(503);
    }
}
