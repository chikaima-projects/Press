<?php

namespace App\Extensions;

/**
 * The open-source edition's plan: every feature included, no limits.
 */
final class UnlimitedEntitlements implements Entitlements
{
    public function allows(string $feature): bool
    {
        return true;
    }

    public function limit(string $resource): ?int
    {
        return null;
    }
}
