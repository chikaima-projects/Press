<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Portability\SiteExporter;
use Illuminate\Console\Command;

/**
 * Export the website to a file from the command line, for sites too large
 * to move comfortably through the browser.
 */
class ExportWebsiteCommand extends Command
{
    protected $signature = 'cms:export
        {path : Where to write the export (.zip)}
        {--user= : Email address of the super admin the export is made as}
        {--without-media : Leave the media files out}';

    protected $description = 'Export pages, posts, media and design to a file another Press by C website can import';

    public function handle(SiteExporter $exporter): int
    {
        $user = User::query()->where('email', (string) $this->option('user'))->first();

        if ($user === null || ! $user->isSuperAdmin()) {
            $this->error('Give the email address of a super admin with --user.');

            return self::FAILURE;
        }

        $path = (string) $this->argument('path');

        if (file_exists($path)) {
            $this->error("{$path} already exists.");

            return self::FAILURE;
        }

        $temp = $exporter->export($user, ! $this->option('without-media'));

        if (! @copy($temp, $path)) {
            @unlink($temp);
            $this->error("Could not write {$path}.");

            return self::FAILURE;
        }

        @unlink($temp);
        $this->info("Exported to {$path}.");

        return self::SUCCESS;
    }
}
