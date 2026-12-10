<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Livewire's temporary upload route takes files for any component, so its
 * size ceiling is the one every signed-in user gets. Only a super admin,
 * who can import a whole website, may send the much larger file an
 * export with its pictures can be.
 */
class LimitTemporaryUploads
{
    /** Kilobytes: the largest website export accepted through the admin. */
    public const IMPORT_MAX_KB = 262144;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && Gate::forUser($user)->allows('modify', Setting::class)) {
            config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:'.self::IMPORT_MAX_KB]]);
        }

        return $next($request);
    }
}
