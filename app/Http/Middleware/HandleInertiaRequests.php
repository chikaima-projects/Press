<?php

namespace App\Http\Middleware;

use App\Support\Features;
use Filament\Facades\Filament;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

/**
 * Shares root template data and common props with Inertia.
 */
class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
                'can_access_admin' => (bool) $request->user()?->canAccessPanel(Filament::getPanel('admin')),
            ],
            'features' => fn () => Features::forFrontend(),
            'modules' => [
                'billing' => [
                    'enabled' => Features::billing(),
                    'navigation' => [
                        'enabled' => (bool) config('billing.navigation.enabled'),
                        'show_pricing' => (bool) config('billing.navigation.show_pricing'),
                        'show_subscriptions' => (bool) config('billing.navigation.show_subscriptions'),
                    ],
                ],
            ],
            'status' => fn () => session('status'),
            'error' => fn () => session('error'),
            // Which website form was just sent, and its thank-you message.
            'formSubmitted' => fn () => session('form_submitted'),
            // Route list for ziggy's route() during server-side rendering.
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}
