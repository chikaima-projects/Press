<?php

namespace Tests\Feature\Billing;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Tests\TestCase;

/**
 * Laravel skips request-forgery checks while running unit tests, so the
 * normal webhook tests cannot detect a missing CSRF exemption. This test
 * runs the middleware as it behaves in production.
 */
class WebhookCsrfExemptionTest extends TestCase
{
    public function test_stripe_webhook_route_is_exempt_from_request_forgery_protection(): void
    {
        $response = $this->productionMiddleware()->handle(
            $this->serverToServerPost(route('webhooks.stripe', absolute: false)),
            fn () => response('passed')
        );

        $this->assertSame('passed', $response->getContent());
    }

    public function test_other_server_to_server_posts_are_still_rejected(): void
    {
        $this->expectException(TokenMismatchException::class);

        $this->productionMiddleware()->handle(
            $this->serverToServerPost('/billing/subscribe'),
            fn () => response('passed')
        );
    }

    /**
     * The middleware with the exemptions from bootstrap/app.php (registered
     * statically at boot), minus the unit-test bypass.
     */
    private function productionMiddleware(): PreventRequestForgery
    {
        return new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };
    }

    /**
     * A POST like Stripe sends: no session, no CSRF token, no Sec-Fetch-Site.
     */
    private function serverToServerPost(string $path): Request
    {
        $request = Request::create($path, 'POST');
        $request->setLaravelSession($this->app['session.store']);

        return $request;
    }
}
