<?php

namespace App\Services\Media;

use App\Enums\MediaVisibility;
use App\Models\Media;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use finfo;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Stores uploads in the media library after checking what the file really
 * is. The client's file name and MIME type are never trusted: the type is
 * detected from the contents, the extension comes from the detected type,
 * and the stored name is random.
 *
 * Raster images are decoded and re-encoded, which verifies their integrity
 * and strips EXIF and other embedded metadata (such as GPS location).
 * Animated GIFs are stored as uploaded to keep their animation.
 */
class MediaUploader
{
    private const REENCODE = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function upload(
        User $actor,
        UploadedFile $file,
        MediaVisibility $visibility = MediaVisibility::Public,
        ?string $altText = null,
        ?string $caption = null,
        ?string $directory = null,
    ): Media {
        Gate::forUser($actor)->authorize('create', Media::class);

        // Only the app chooses a folder (sample content goes to demo/...); uploads use media/YYYY/MM.
        if ($directory !== null && preg_match('#^[a-z0-9-]+(/[a-z0-9-]+)*$#', $directory) !== 1) {
            throw new InvalidArgumentException("Invalid media directory [{$directory}].");
        }

        if (! $file->isValid()) {
            $this->fail('The upload did not complete.');
        }

        if ($file->getSize() > (int) config('cms.media.max_upload_kb') * 1024) {
            $this->fail('The file is larger than '.config('cms.media.max_upload_kb').' KB.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()) ?: '';
        $extension = config('cms.media.allowed_types')[$mime] ?? null;

        if ($extension === null) {
            $this->fail('This file type is not allowed.');
        }

        [$contents, $width, $height] = str_starts_with($mime, 'image/')
            ? $this->processImage($file->getRealPath(), $mime)
            : [$this->processDocument($file->getRealPath(), $mime), null, null];

        $disk = $visibility === MediaVisibility::Public
            ? config('cms.media.public_disk')
            : config('cms.media.private_disk');

        $path = sprintf(
            '%s/%s.%s',
            $directory ?? config('cms.media.directory', 'media').'/'.now()->format('Y/m'),
            Str::lower((string) Str::ulid()),
            $extension,
        );

        $this->store($disk, $path, $contents, $visibility);

        $media = new Media(['alt_text' => $altText, 'caption' => $caption]);
        $media->forceFill([
            'disk' => $disk,
            'path' => $path,
            'filename' => $this->safeFilename($file->getClientOriginalName(), $extension),
            'mime_type' => $mime,
            'extension' => $extension,
            'size' => strlen($contents),
            'width' => $width,
            'height' => $height,
            'visibility' => $visibility,
            'checksum' => hash('sha256', $contents),
            'uploaded_by' => $actor->getKey(),
        ])->save();

        $this->audit->record('media.uploaded', $actor, $media, ['filename' => $media->filename]);

        return $media;
    }

    /**
     * Buckets (S3, R2 and similar) get no per-file ACL: many refuse ACLs
     * outright, and public access is granted by the bucket or its public
     * domain instead. A failed write is reported, never saved as media.
     */
    private function store(string $disk, string $path, string $contents, MediaVisibility $visibility): void
    {
        $options = config("filesystems.disks.{$disk}.driver") === 's3'
            ? []
            : ['visibility' => $visibility === MediaVisibility::Public ? 'public' : 'private'];

        try {
            $stored = Storage::disk($disk)->put($path, $contents, $options);
        } catch (\Throwable $e) {
            Log::warning('Media upload could not be stored', ['disk' => $disk, 'error' => $e->getMessage()]);
            $stored = false;
        }

        if ($stored === false) {
            $this->fail('The file could not be stored. Check Site Settings > Storage.');
        }
    }

    /**
     * @return array{0: string, 1: int, 2: int}
     */
    private function processImage(string $path, string $mime): array
    {
        $info = @getimagesize($path);

        if ($info === false || $info['mime'] !== $mime) {
            $this->fail('The image is damaged or not a real image.');
        }

        [$width, $height] = $info;

        if ($width < 1 || $height < 1
            || $width > (int) config('cms.media.max_image_width')
            || $height > (int) config('cms.media.max_image_height')) {
            $this->fail(sprintf(
                'Images may be at most %d x %d pixels.',
                config('cms.media.max_image_width'),
                config('cms.media.max_image_height'),
            ));
        }

        if (! in_array($mime, self::REENCODE, true) || ! extension_loaded('gd')) {
            return [(string) file_get_contents($path), $width, $height];
        }

        $image = @imagecreatefromstring((string) file_get_contents($path));

        if (! $image instanceof GdImage) {
            $this->fail('The image is damaged or not a real image.');
        }

        return [$this->encode($image, $mime), $width, $height];
    }

    private function encode(GdImage $image, string $mime): string
    {
        ob_start();

        try {
            match ($mime) {
                'image/jpeg' => imagejpeg($image, null, 90),
                'image/png' => (function () use ($image) {
                    imagesavealpha($image, true);
                    imagepng($image, null, 6);
                })(),
                'image/webp' => imagewebp($image, null, 90),
                default => throw new InvalidArgumentException("Unsupported image type [{$mime}]."),
            };

            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function processDocument(string $path, string $mime): string
    {
        $contents = (string) file_get_contents($path);

        if ($mime === 'application/pdf' && ! str_starts_with($contents, '%PDF-')) {
            $this->fail('The document is damaged.');
        }

        return $contents;
    }

    private function safeFilename(string $original, string $extension): string
    {
        $name = pathinfo($original, PATHINFO_FILENAME);
        $name = preg_replace('/[^\pL\pN._ -]+/u', '', $name) ?: 'file';

        return mb_substr(trim($name), 0, 200).'.'.$extension;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
