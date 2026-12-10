<?php

namespace App\Http\Middleware;

use App\Filament\Pages\SetUp;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On a fresh install, sends the super admin to first-run setup the first
 * time they open the admin, until they finish or skip it. Other staff are
 * never sent there.
 */
class RedirectToSetup
{
    private const ALLOWED_ROUTES = [
        'filament.admin.pages.setup',
        'filament.admin.auth.logout',
        '*livewire.update',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            ! $user instanceof User
            || $request->routeIs(...self::ALLOWED_ROUTES)
            || ! $request->isMethod('GET')
            || ! $user->isSuperAdmin()
            || ! SetUp::pending()
        ) {
            return $next($request);
        }

        return redirect()->to(SetUp::getUrl());
    }
}
