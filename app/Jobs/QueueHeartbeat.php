<?php

namespace App\Jobs;

use App\Services\Operations\HealthChecks;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Cache;

/**
 * Sent by the scheduler every five minutes; when a worker processes it, the
 * health check knows the queue is moving.
 */
class QueueHeartbeat implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 1;

    public function handle(): void
    {
        Cache::forever(HealthChecks::QUEUE_HEARTBEAT, now()->toIso8601String());
    }
}
