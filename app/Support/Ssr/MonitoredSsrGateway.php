<?php

namespace App\Support\Ssr;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Inertia\Ssr\HttpGateway;
use Inertia\Ssr\Response;

/**
 * Inertia's SSR gateway, but a failure is not silent: when SSR is enabled
 * and built yet the render server cannot be reached, the page is still
 * served (rendered in the browser, with all SEO metadata already in the
 * HTML) and a warning is logged, at most once every five minutes.
 */
class MonitoredSsrGateway extends HttpGateway
{
    public function dispatch(array $page): ?Response
    {
        $response = parent::dispatch($page);

        if ($response === null && $this->shouldDispatch()) {
            $this->reportFailure($page);
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $page
     */
    private function reportFailure(array $page): void
    {
        if (! Cache::add('inertia-ssr-failure-reported', true, now()->addMinutes(5))) {
            return;
        }

        Log::warning('Server-side rendering is unavailable; pages are being rendered in the browser.', [
            'ssr_url' => $this->getUrl('/render'),
            'component' => $page['component'] ?? null,
            'url' => $page['url'] ?? null,
        ]);
    }
}
