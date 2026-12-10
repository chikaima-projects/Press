<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Features;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Filament's sign-in check for the admin panel, with one change: a signed-in
 * member (or anyone else who may not use the panel) who opens an admin page
 * is sent to their own area instead of seeing an admin error page. Other
 * requests (form posts, Livewire calls) are still refused with a 403.
 */
class AuthenticateAdmin extends Authenticate
{
    protected function authenticate($request, array $guards): void
    {
        $user = Filament::auth()->user();

        if ($user instanceof User
            && ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())
            && $request->isMethod('GET')
            && ! $request->hasHeader('X-Livewire')) {
            throw new HttpResponseException(redirect()->to(
                Features::memberAccounts() ? route('dashboard') : '/',
            ));
        }

        parent::authenticate($request, $guards);
    }
}
