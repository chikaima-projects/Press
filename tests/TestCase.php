<?php

namespace Tests;

use App\Services\Mail\MailDeliveryTest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

/**
 * Class TestCase.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tests never reach the internet: a request no test faked fails
        // straight away instead of waiting on a real server. Local
        // addresses stay open for the SSR render server.
        Http::preventStrayRequests();
        Http::allowStrayRequests(['http://127.0.0.1:*', 'http://localhost:*']);
    }

    /**
     * Record a passed test email for the current mail settings, which
     * email verification needs before it takes effect.
     */
    protected function markMailDeliveryTested(): void
    {
        app(MailDeliveryTest::class)->recordPass();
    }
}
