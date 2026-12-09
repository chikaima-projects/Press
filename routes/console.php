<?php

use App\Services\Analytics\AnalyticsReport;
use App\Services\Billing\WebhookService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('billing:webhooks:retry {--max-retries=3}', function (WebhookService $webhookService) {
    $webhookService->retryFailedWebhooks((int) $this->option('max-retries'));

    $this->info('Failed billing webhooks retry pass completed.');
})->purpose('Retry failed billing webhook logs');

Schedule::command('billing:webhooks:retry')->everyFiveMinutes()->withoutOverlapping();

Schedule::command('content:publish-scheduled')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('content:prune-revisions')->daily()->onOneServer();

// Rebuild the site search index nightly, in case anything slipped past the events.
Schedule::command('cms:search-index')->dailyAt('03:30')->withoutOverlapping()->onOneServer();

// Delete form submissions older than each form keeps them.
Schedule::command('forms:prune-submissions')->dailyAt('03:45')->onOneServer();

Artisan::command('analytics:prune', function (AnalyticsReport $report) {
    $this->info($report->prune().' old page views deleted.');
})->purpose('Delete page views older than the analytics retention period');

Schedule::command('analytics:prune')->daily()->onOneServer();

Schedule::command('billing:renewals')->dailyAt('08:00')->withoutOverlapping()->onOneServer();

// Keeps the "update available" badge in the admin current without calling GitHub on page loads.
Schedule::command('cms:update --check')->hourly()->withoutOverlapping()->onOneServer();
