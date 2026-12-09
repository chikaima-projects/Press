<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires users to complete verification before protected access.
 */
class EnsureUserIsVerified
{
    private const EMAIL_SENT_SESSION_KEY = 'verification.email_prompt_sent';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        /** @var User $user */
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        // Accounts without an email address (legacy phone-only accounts) have
        // nothing to verify since SMS verification was removed.
        if (! $user->email || $user->hasVerifiedEmail()) {
            $request->session()->forget(self::EMAIL_SENT_SESSION_KEY);

            return $next($request);
        }

        $this->sendVerificationEmailOnce($request, $user);

        return Inertia::render('auth/verify-email');
    }

    private function sendVerificationEmailOnce(Request $request, $user): void
    {
        if ($request->session()->has(self::EMAIL_SENT_SESSION_KEY)) {
            return;
        }

        $user->sendVerificationEmailWithRateLimit();
        $request->session()->put(self::EMAIL_SENT_SESSION_KEY, true);
    }
}
