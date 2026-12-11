<?php

namespace App\Console\Commands;

use App\Models\SystemUpdate;
use App\Services\Updates\UpdateManager;
use Illuminate\Console\Command;

class UpdateWebsite extends Command
{
    protected $signature = 'cms:update
        {--run= : Carry out an update started from the admin (its id)}
        {--check : Only show the installed and the latest version}
        {--force : Update without asking}';

    protected $description = 'Update this website to the latest GitHub release';

    public function handle(UpdateManager $updates): int
    {
        if ($this->option('run') !== null) {
            $update = SystemUpdate::query()->find((int) $this->option('run'));

            if ($update === null || $update->status !== SystemUpdate::PENDING) {
                $this->components->error('No pending update with that id.');

                return self::FAILURE;
            }

            return $updates->run($update) ? self::SUCCESS : self::FAILURE;
        }

        $updates->refreshWaiting(fresh: true);
        $current = $updates->currentVersion();
        $release = $updates->latestRelease();

        $this->components->twoColumnDetail('Installed', $updates->currentBuild() ?? 'unknown');
        $this->components->twoColumnDetail('Latest release', $release['tag'] ?? 'not found');

        if ($release === null || ! $updates->isNewer($release['tag'], $current)) {
            $this->components->info($release === null ? 'Could not read the latest release from GitHub.' : 'Already up to date.');

            return $release === null ? self::FAILURE : self::SUCCESS;
        }

        if ($this->option('check')) {
            return self::SUCCESS;
        }

        $failed = array_filter($updates->preflight(), fn (array $check) => ! $check['ok']);

        foreach ($failed as $check) {
            $this->components->error($check['label'].': '.$check['detail']);
        }

        // The command line keeps every local change; choose per file on the Updates page.
        $changes = $failed === [] ? $updates->reviewChanges($release['tag']) : [];

        if ($changes !== []) {
            $this->components->info(count($changes).' files changed on this site are kept (a copy of each is saved first):');

            foreach ($changes as $change) {
                $this->components->twoColumnDetail($change['path'], $change['incoming'] === true ? '<fg=yellow>also changed by the update: yours is kept</>' : $change['change']);
            }
        }

        if ($failed !== [] || (! $this->option('force') && ! $this->confirm('Update to '.$release['tag'].' now?'))) {
            return self::FAILURE;
        }

        $update = SystemUpdate::query()->create([
            'from_version' => $updates->currentBuild(),
            'from_commit' => $updates->headCommit(),
            'to_version' => $release['tag'],
            'status' => SystemUpdate::PENDING,
        ]);

        $ok = $updates->run($update);
        $this->line((string) $update->fresh()?->log);

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
