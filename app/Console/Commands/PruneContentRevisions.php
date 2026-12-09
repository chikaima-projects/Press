<?php

namespace App\Console\Commands;

use App\Services\Content\RevisionPruner;
use Illuminate\Console\Command;

class PruneContentRevisions extends Command
{
    protected $signature = 'content:prune-revisions {--keep= : Versions to keep per item (default: cms.revisions.keep)}';

    protected $description = 'Delete old page and post revisions beyond the retention limit';

    public function handle(RevisionPruner $pruner): int
    {
        $keep = $this->option('keep');
        $deleted = $pruner->prune($keep !== null ? (int) $keep : null);

        $this->components->info("Deleted {$deleted} old revision(s).");

        return self::SUCCESS;
    }
}
