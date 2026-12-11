<?php

namespace App\Extensions;

/**
 * What the current installation's plan includes.
 *
 * The open-source edition binds UnlimitedEntitlements: everything is
 * included and nothing is capped. A hosting or commercial package binds its
 * own implementation from its service provider, which takes precedence:
 *
 *     $this->app->singleton(Entitlements::class, PlanEntitlements::class);
 *
 * Entitlements decide what a plan *may* use. Administrators still switch
 * modules on and off in Site Settings; a module is only on when both allow it.
 */
interface Entitlements
{
    /**
     * Whether the plan includes a feature. Core modules use their short names
     * from Features::modules() (for example "billing" or "blog"); packages may
     * check their own names (for example "ai_builder").
     */
    public function allows(string $feature): bool;

    /**
     * The most of a countable resource the plan allows (for example "sites",
     * "editors" or "ai_messages"), or null when it is unlimited.
     */
    public function limit(string $resource): ?int;
}
