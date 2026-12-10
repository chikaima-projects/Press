<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Pages\ImportExport;
use App\Http\Controllers\Controller;
use App\Jobs\ExportWebsite;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sends a finished website export. Served from here rather than through
 * Livewire, which would hold the whole (possibly very large) file in memory.
 */
class WebsiteExportController extends Controller
{
    public function __invoke(string $name): StreamedResponse
    {
        abort_unless(ImportExport::canAccess() && preg_match(ExportWebsite::FILE_PATTERN, $name) === 1, 404);

        $path = ExportWebsite::DIRECTORY.'/'.$name;
        abort_unless(Storage::disk(ExportWebsite::DISK)->exists($path), 404);

        return Storage::disk(ExportWebsite::DISK)->download($path);
    }
}
