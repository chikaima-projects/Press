<?php

namespace App\Services\Analytics;

use App\Models\PageView;
use App\Support\Features;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records public page views without cookies or personal data. Skips bots,
 * staff, previews, prefetches, partial reloads, errors and visitors who ask
 * not to be tracked (Do Not Track or Global Privacy Control).
 */
class VisitTracker
{
    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|monitor|uptime|curl|wget|python|httpclient|headless|lighthouse|pingdom|phantom/i';

    public function shouldTrack(Request $request, Response $response): bool
    {
        $agent = (string) $request->userAgent();

        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && $request->routeIs('home', 'website.page', 'blog.*')
            && ! $request->attributes->has('design.preview')
            && ! $request->headers->has('X-Inertia-Partial-Component')
            && ! in_array(strtolower((string) $request->header('Purpose', $request->header('Sec-Purpose', ''))), ['prefetch', 'prerender'], true)
            && $request->header('DNT') !== '1'
            && $request->header('Sec-GPC') !== '1'
            && $agent !== ''
            && preg_match(self::BOTS, $agent) !== 1
            && ! $request->user()?->canAccessPanel(Filament::getPanel('admin'))
            && Features::enabled(Features::ANALYTICS);
    }

    public function record(Request $request): void
    {
        $agent = (string) $request->userAgent();

        PageView::query()->create([
            'path' => Str::limit('/'.ltrim($request->path(), '/'), 250, ''),
            'visitor' => hash_hmac('sha256', $request->ip().'|'.$agent, $this->dailySalt()),
            'referrer_host' => $this->referrerHost($request),
            'device' => $this->device($agent),
            'created_at' => now(),
        ]);
    }

    private function dailySalt(): string
    {
        return hash_hmac('sha256', now()->toDateString(), (string) config('app.key'));
    }

    private function referrerHost(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);

        if (! is_string($host) || $host === '' || strcasecmp($host, $request->getHost()) === 0) {
            return null;
        }

        return Str::limit(Str::lower(Str::after($host, 'www.')), 250, '');
    }

    private function device(string $agent): string
    {
        return match (true) {
            preg_match('/iPad|Tablet|PlayBook|Silk|Android(?!.*Mobi)/i', $agent) === 1 => 'tablet',
            preg_match('/Mobi|iPhone|iPod|Android.*Mobi|Windows Phone/i', $agent) === 1 => 'mobile',
            default => 'desktop',
        };
    }
}
