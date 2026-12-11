<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Fortify;

/**
 * After signing up with a password. Fortify has already signed the new
 * account in; one on the waiting list is signed straight out again and
 * told it waits for approval.
 */
final class RegisterResponse implements RegisterResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        $user = $request->user();

        if ($user?->isWaitlisted()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', __('Thanks for signing up! Your account is on the waiting list. We will email you as soon as it is approved.'));
        }

        return redirect()->intended(Fortify::redirects('register'));
    }
}
