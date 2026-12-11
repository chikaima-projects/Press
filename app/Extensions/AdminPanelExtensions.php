<?php

namespace App\Extensions;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Container\Attributes\Singleton;

/**
 * Lets packages add to the admin panel without editing AdminPanelProvider.
 *
 * Register from a package service provider's register() method, so the
 * change is in place before Filament builds the panel:
 *
 *     $this->app->make(AdminPanelExtensions::class)->plugin(AiBuilderPlugin::make());
 *
 *     $this->app->make(AdminPanelExtensions::class)->extend(
 *         fn (Panel $panel) => $panel->pages([BuildWithAi::class]),
 *     );
 *
 * Extensions run after the core configuration, in the order they were added.
 */
#[Singleton]
final class AdminPanelExtensions
{
    /** @var list<Closure(Panel): mixed> */
    private array $callbacks = [];

    /**
     * @param  Closure(Panel): mixed  $callback  Changes the panel in place; any return value is ignored.
     */
    public function extend(Closure $callback): void
    {
        $this->callbacks[] = $callback;
    }

    public function plugin(Plugin $plugin): void
    {
        $this->extend(fn (Panel $panel) => $panel->plugin($plugin));
    }

    public function apply(Panel $panel): Panel
    {
        foreach ($this->callbacks as $callback) {
            $callback($panel);
        }

        return $panel;
    }
}
