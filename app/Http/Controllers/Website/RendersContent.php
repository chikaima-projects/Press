<?php

namespace App\Http\Controllers\Website;

use App\Models\ContentVersion;
use App\Models\SubscriptionPlan;
use App\Models\VersionedModel;
use App\Services\Website\ContentAccess;
use App\Services\Website\Seo;
use App\Support\Features;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shared visibility handling for pages and posts.
 */
trait RendersContent
{
    /**
     * The password form or a 403 when the visitor may not see the content,
     * otherwise null.
     */
    protected function guard(Request $request, VersionedModel $content, ContentVersion $version): ?Response
    {
        $access = app(ContentAccess::class);

        return match ($access->decide($request, $content, $version)) {
            ContentAccess::ALLOWED => null,
            ContentAccess::FORBIDDEN => abort(403),
            ContentAccess::PASSWORD_REQUIRED => $this->passwordForm($request, $content),
            ContentAccess::SUBSCRIPTION_REQUIRED => $this->subscriptionGate($request, $content, $version),
        };
    }

    /**
     * What visitors without the right plan see: the title, the excerpt or
     * search description, and the plans that open it. Never the content.
     */
    private function subscriptionGate(Request $request, VersionedModel $content, ContentVersion $version): Response
    {
        $title = (string) $version->get('title');
        $seo = app(Seo::class)->restricted($title);
        $planIds = app(ContentAccess::class)->planIds($content);
        $user = $request->user();

        $plans = SubscriptionPlan::query()->active()->ordered()
            ->when($planIds !== [], fn ($q) => $q->whereIn('id', $planIds))
            ->get(['id', 'name', 'description'])
            ->map(fn (SubscriptionPlan $plan) => ['id' => $plan->id, 'name' => $plan->name, 'description' => $plan->description])
            ->all();

        return $this->private($request, Inertia::render('website/locked', [
            'title' => $title,
            'summary' => $version->get('excerpt') ?: data_get($version->get('seo', []), 'description'),
            'plans' => $plans,
            'any_plan' => $planIds === [],
            'signed_in' => $user !== null,
            'login_url' => Route::has('login') ? route('login') : null,
            'pricing_url' => Features::billing() && Route::has('pricing.show') ? route('pricing.show') : null,
            'document_title' => $seo->title(),
        ])->withViewData(['seo' => $seo->toArray()])->toResponse($request));
    }

    private function passwordForm(Request $request, VersionedModel $content): Response
    {
        $seo = app(Seo::class)->restricted(__('Password required'));

        return $this->private($request, Inertia::render('website/password', [
            'action' => route('website.unlock', ['type' => $content::contentType(), 'id' => $content->getKey()]),
            'document_title' => $seo->title(),
        ])->withViewData(['seo' => $seo->toArray()])->toResponse($request));
    }

    /**
     * Keep a response out of shared caches and search engines.
     */
    protected function private(Request $request, Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    /**
     * Finish a content response with the right caching for its visibility.
     */
    protected function respond(Request $request, InertiaResponse $page, ContentVersion $version, ?VersionedModel $content = null): Response
    {
        $response = $page->toResponse($request);

        return app(ContentAccess::class)->isRestricted($version, $content) ? $this->private($request, $response) : $response;
    }
}
