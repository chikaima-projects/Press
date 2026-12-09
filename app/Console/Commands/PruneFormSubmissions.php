<?php

namespace App\Console\Commands;

use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Console\Command;

/**
 * Deletes submissions older than their form keeps them (brief §16.6).
 * Submissions whose form was deleted follow the default period.
 */
class PruneFormSubmissions extends Command
{
    protected $signature = 'forms:prune-submissions';

    protected $description = 'Delete form submissions older than their retention period';

    public function handle(): int
    {
        $deleted = 0;

        foreach (Form::query()->get(['id', 'retention_days']) as $form) {
            $deleted += FormSubmission::query()
                ->where('form_id', $form->getKey())
                ->where('created_at', '<', now()->subDays($form->retentionDays()))
                ->delete();
        }

        $deleted += FormSubmission::query()
            ->whereNull('form_id')
            ->where('created_at', '<', now()->subDays(Form::DEFAULT_RETENTION_DAYS))
            ->delete();

        $this->info("Deleted {$deleted} old form submissions.");

        return self::SUCCESS;
    }
}
