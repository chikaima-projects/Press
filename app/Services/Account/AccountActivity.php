<?php

namespace App\Services\Account;

use App\Models\AccountEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use STS\FilamentImpersonate\ImpersonateManager;

/**
 * Records what happens on a member's account, for their dashboard. Nothing
 * is recorded while staff are impersonating the member.
 */
class AccountActivity
{
    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(User $user, string $type, array $properties = []): void
    {
        if (app(ImpersonateManager::class)->isImpersonating()) {
            return;
        }

        $agent = $this->request->userAgent();

        AccountEvent::query()->create([
            'user_id' => $user->getKey(),
            'type' => $type,
            'properties' => $properties ?: null,
            'ip_address' => $this->request->ip(),
            'user_agent' => $agent === null ? null : Str::limit($agent, 252),
        ]);
    }
}
