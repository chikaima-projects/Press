<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * The demo sign-ins a fresh download comes with. They share a public
 * password, so setup replaces the admin and removes the demo members.
 */
class StarterAccounts
{
    public const DOMAIN = 'press.chikaima.com';

    public const ADMIN = 'demo@press.chikaima.com';

    /** Demo member accounts, for trying the member area. */
    public const MEMBERS = ['user1@press.chikaima.com', 'user2@press.chikaima.com'];

    public const PASSWORD = 'password';

    public static function isStarterEmail(string $email): bool
    {
        return str_ends_with(strtolower($email), '@'.self::DOMAIN);
    }

    public static function unusedMembersExist(): bool
    {
        return User::withTrashed()->whereIn('email', self::MEMBERS)->where('must_change_password', true)->exists();
    }

    /**
     * Delete the demo members nobody has taken over: still flagged to change
     * the public password and still using it. Returns how many went.
     */
    public static function removeUnusedMembers(?User $keep = null): int
    {
        $removed = 0;

        User::withTrashed()
            ->whereIn('email', self::MEMBERS)
            ->when($keep !== null, fn ($query) => $query->whereKeyNot($keep->getKey()))
            ->get()
            ->filter(fn (User $user) => $user->must_change_password
                && ! $user->isSuperAdmin()
                && Hash::check(self::PASSWORD, (string) $user->getAuthPassword()))
            ->each(function (User $user) use (&$removed): void {
                $user->syncRoles([]);
                $user->forceDelete();
                $removed++;
            });

        return $removed;
    }
}
