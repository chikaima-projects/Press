<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Portability\SiteExporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Builds a website export in the background (exports with every picture
 * can take a while) and keeps it in private storage for download from
 * System › Import and export. Old exports are removed after a week.
 */
class ExportWebsite implements ShouldQueue
{
    use Queueable;

    public const DISK = 'local';

    public const DIRECTORY = 'exports';

    public const FILE_PATTERN = '/^(?:press-by-c|cpress)-export-\d{4}-\d{2}-\d{2}-\d{6}-[a-z0-9]{8}\.zip$/';

    public const KEEP_DAYS = 7;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(public readonly int $userId, public readonly bool $withMedia = true) {}

    public function handle(SiteExporter $exporter): void
    {
        $user = User::query()->find($this->userId);

        if ($user === null) {
            return;
        }

        $path = $exporter->export($user, $this->withMedia);

        try {
            $name = 'press-by-c-export-'.now()->format('Y-m-d-His').'-'.Str::lower(Str::random(8)).'.zip';
            $stream = fopen($path, 'rb');
            Storage::disk(self::DISK)->writeStream(self::DIRECTORY.'/'.$name, $stream);

            if (is_resource($stream)) {
                fclose($stream);
            }
        } finally {
            @unlink($path);
        }
    }

    /**
     * Delete exports older than a week. Run daily by the scheduler.
     */
    public static function prune(): int
    {
        $disk = Storage::disk(self::DISK);
        $deleted = 0;

        foreach ($disk->files(self::DIRECTORY) as $file) {
            if ($disk->lastModified($file) < now()->subDays(self::KEEP_DAYS)->getTimestamp()) {
                $disk->delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }
}
