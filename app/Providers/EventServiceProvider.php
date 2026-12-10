<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

/**
 * Listeners in app/Listeners are found automatically from their handle()
 * methods, so none are listed here: listing them as well ran each one twice
 * (for example, every impersonation was logged twice).
 */
class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [];
}
