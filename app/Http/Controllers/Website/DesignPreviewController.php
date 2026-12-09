<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Services\Design\DesignPreview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Entry points for previewing an unpublished website design.
 */
class DesignPreviewController extends Controller
{
    public function __construct(private readonly DesignPreview $preview) {}

    /**
     * Designers: preview the current draft, starting at ?to=/some/page.
     */
    public function start(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can(DesignPreview::ABILITY), 403);

        $this->preview->startDraft($request->user());

        return redirect($this->destination($request));
    }

    /**
     * Anyone with a shareable link: preview that design version.
     */
    public function link(string $token): RedirectResponse
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40,100}$/', $token) === 1 && $this->preview->startLink($token), 404);

        return redirect('/');
    }

    public function exit(Request $request): RedirectResponse
    {
        $this->preview->stop();

        return $request->user()?->can(DesignPreview::ABILITY) ? redirect('/admin/design') : redirect('/');
    }

    /**
     * A page showing every component in the previewed design: type scale,
     * buttons, cards and sample blocks.
     */
    public function components(Request $request): Response
    {
        abort_unless($request->attributes->has('design.preview'), 404);

        return Inertia::render('website/design-components');
    }

    /**
     * Only same-site paths, never another host.
     */
    private function destination(Request $request): string
    {
        $to = (string) $request->query('to', '/');

        return preg_match('#^/(?![/\\\\])[^\s]*$#', $to) === 1 ? $to : '/';
    }
}
