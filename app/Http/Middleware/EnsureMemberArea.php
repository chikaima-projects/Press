<?php

namespace App\Http\Middleware;

use App\Support\Features;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The member area (dashboard, account settings, subscriptions) only exists
 * while member accounts are switched on in Site Settings. Staff are sent to
 * the admin panel instead; everyone else gets a 404.
 */
class EnsureMemberArea
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Features::memberAccounts()) {
            return $next($request);
        }

        if ($request->user()?->canAccessPanel(Filament::getPanel('admin')) && $request->isMethod('GET')) {
            return redirect('/admin');
        }

        abort(404);
    }
}
