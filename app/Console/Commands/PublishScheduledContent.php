<?php

namespace App\Console\Commands;

use App\Services\Content\ContentPublisher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Runs every minute from the scheduler. Overdue items (e.g. after downtime)
 * are published on the next run.
 */
class PublishScheduledContent extends Command
{
    protected $signature = 'content:publish-scheduled';

    protected $description = 'Publish scheduled pages and posts whose publication time has passed';

    public function handle(ContentPublisher $publisher): int
    {
        // Guard against overlapping runs on any server sharing this cache.
        $lock = Cache::lock('content:publish-scheduled', 300);

        if (! $lock->get()) {
            $this->components->warn('Another run is in progress.');

            return self::SUCCESS;
        }

        try {
            $result = $publisher->publishDue();
        } finally {
            $lock->release();
        }

        $this->components->info("Published {$result['published']} item(s); {$result['failed']} failed.");

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
