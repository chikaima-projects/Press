<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\Features;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Creates accounts from the "Create account" form (with a password).
 * Sign-ups by emailed code go through App\Services\Auth\EmailSignIn.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        if (! Features::enabled(Features::REGISTRATION)) {
            throw ValidationException::withMessages([
                'email' => __('Registration is currently disabled.'),
            ]);
        }

        if (! Features::passwordSignIn()) {
            throw ValidationException::withMessages([
                'email' => __('Create your account with a code sent by email instead.'),
            ]);
        }

        $input['email'] = Str::lower(trim((string) ($input['email'] ?? '')));

        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ])->validate();

        $user = new User;
        // forceFill: waitlisted_at is not mass assignable.
        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'waitlisted_at' => Features::registrationNeedsApproval() ? now() : null,
        ])->save();

        return $user;
    }
}
