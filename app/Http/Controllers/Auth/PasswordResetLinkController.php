<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoadEmailConfig;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handles requests to send password reset links.
 */
class PasswordResetLinkController extends Controller
{
    use LoadEmailConfig;

    /**
     * Show the password reset link request page.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Handle an incoming password reset link request.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'login' => ['required', 'string'],
        ]);

        $user = User::where('email', $request->login)
            ->orWhere('phone', $request->login)
            ->first();

        if (! $user) {
            return back()->with('status', __('A reset link will be sent if the account exists.'));
        }

        // Reset links are only delivered by email. Legacy phone-only accounts
        // must have an email address added by an administrator first.
        if (blank($user->email)) {
            Log::notice('Password reset requested for an account without an email address.', [
                'user_id' => $user->id,
            ]);

            return back()->with('status', __('A reset link will be sent if the account exists.'));
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        $this->loadEmailConfig();
        $user->notify(new ResetPassword($token));

        return back()->with('status', __('A reset link will be sent if the account exists.'));
    }
}
