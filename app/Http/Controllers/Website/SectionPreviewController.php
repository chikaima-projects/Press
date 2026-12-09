<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\ReusableSection;
use App\Services\Content\ReusableSections;
use App\Services\Website\BlockPresenter;
use App\Services\Website\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows a reusable section's draft on its own, for people who may edit it.
 * Never cached or indexed.
 */
class SectionPreviewController extends Controller
{
    public function __invoke(Request $request, ReusableSection $section, BlockPresenter $presenter, Seo $seo): Response
    {
        abort_unless($request->user()?->can(ReusableSections::ABILITY), 403);

        $section->loadMissing(['draftVersion', 'publishedVersion']);
        $blocks = ($section->draftVersion ?? $section->publishedVersion)?->get('blocks', []);

        $seo->page(['title' => 'Preview: '.$section->name, 'noindex' => true, 'canonical' => url('/')]);

        $response = Inertia::render('website/section-preview', [
            'name' => $section->name,
            'blocks' => $presenter->present($blocks, ['reusable_section' => $section->getKey()]),
            'document_title' => $seo->title(),
        ])->withViewData(['seo' => $seo->toArray()])->toResponse($request);

        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
