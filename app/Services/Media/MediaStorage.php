<?php

namespace App\Services\Media;

use App\Models\Setting;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Where public media uploads are stored: on this server, or in an S3
 * compatible bucket (Amazon S3, Cloudflare R2 or another provider) set up in
 * Site Settings > Storage. Nothing has to be set in the environment.
 *
 * The bucket is registered as the "cloud" disk whenever its details are
 * complete, even while cloud storage is switched off, so files uploaded
 * earlier keep working. Private media always stays on this server.
 */
class MediaStorage
{
    public const DISK = 'cloud';

    public const PROVIDERS = [
        's3' => 'Amazon S3',
        'r2' => 'Cloudflare R2',
        'custom' => 'Other S3-compatible',
    ];

    public const KEYS = [
        'storage.cloud_enabled',
        'storage.provider',
        'storage.key',
        'storage.secret',
        'storage.bucket',
        'storage.region',
        'storage.r2_account_id',
        'storage.endpoint',
        'storage.public_url',
        'storage.path_style',
    ];

    /**
     * Register the bucket from Site Settings and point uploads at it when
     * cloud storage is switched on.
     */
    public function apply(): void
    {
        $settings = $this->settings();
        $config = $this->diskConfig($settings);

        if ($config === null) {
            return;
        }

        Config::set('filesystems.disks.'.self::DISK, $config);
        Storage::forgetDisk(self::DISK);

        if (filter_var($settings['cloud_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            Config::set('cms.media.public_disk', self::DISK);
        }
    }

    public function active(): bool
    {
        return config('cms.media.public_disk') === self::DISK;
    }

    /**
     * Laravel disk configuration for the given settings (keys without the
     * "storage." prefix), or null while they are incomplete.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>|null
     */
    public function diskConfig(array $settings): ?array
    {
        $provider = (string) ($settings['provider'] ?? '');
        $key = trim((string) ($settings['key'] ?? ''));
        $secret = trim((string) ($settings['secret'] ?? ''));
        $bucket = trim((string) ($settings['bucket'] ?? ''));

        if (! array_key_exists($provider, self::PROVIDERS) || $key === '' || $secret === '' || $bucket === '') {
            return null;
        }

        $endpoint = match ($provider) {
            'r2' => $this->r2Endpoint((string) ($settings['r2_account_id'] ?? '')),
            'custom' => $this->httpsUrl((string) ($settings['endpoint'] ?? '')),
            default => null,
        };

        if ($provider !== 's3' && $endpoint === null) {
            return null;
        }

        $region = trim((string) ($settings['region'] ?? ''));

        return [
            'driver' => 's3',
            'key' => $key,
            'secret' => $secret,
            'region' => $provider === 'r2' ? 'auto' : ($region !== '' ? $region : 'us-east-1'),
            'bucket' => $bucket,
            'url' => $this->httpsUrl((string) ($settings['public_url'] ?? '')),
            'endpoint' => $endpoint,
            'use_path_style_endpoint' => $provider === 'r2' || ($provider === 'custom' && filter_var($settings['path_style'] ?? false, FILTER_VALIDATE_BOOLEAN)),
            'throw' => true,
            'report' => false,
        ];
    }

    /**
     * Write, read back and delete a small file with the given settings.
     *
     * @param  array<string, mixed>  $settings
     *
     * @throws RuntimeException with a message for the admin
     */
    public function test(array $settings): void
    {
        $config = $this->diskConfig($settings);

        if ($config === null) {
            throw new RuntimeException('Fill in the provider, access key, secret, bucket and, for R2 or other providers, the account ID or endpoint.');
        }

        $disk = $this->build($config);
        $path = trim((string) config('cms.media.directory', 'media'), '/').'/.press-check-'.Str::lower((string) Str::ulid()).'.txt';
        $body = 'Press by C storage check';

        try {
            $disk->put($path, $body);
            $readBack = $disk->get($path);
        } catch (\Throwable $e) {
            throw new RuntimeException($this->reason($e));
        } finally {
            try {
                $disk->delete($path);
            } catch (\Throwable) {
                // Nothing to clean up if the write failed.
            }
        }

        if ($readBack !== $body) {
            throw new RuntimeException('The test file could not be read back.');
        }
    }

    /**
     * Whether a media record's disk can still be used (a cloud disk whose
     * settings were removed cannot).
     */
    public function diskAvailable(string $disk): bool
    {
        return is_array(config('filesystems.disks.'.$disk));
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function build(array $config): Filesystem
    {
        return Storage::build($config);
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        $settings = [];

        foreach (self::KEYS as $key) {
            $settings[Str::after($key, 'storage.')] = Setting::getValue($key);
        }

        return $settings;
    }

    private function r2Endpoint(string $accountId): ?string
    {
        $accountId = strtolower(trim($accountId));

        return preg_match('/^[a-f0-9]{32}$/', $accountId) === 1 ? "https://{$accountId}.r2.cloudflarestorage.com" : null;
    }

    private function httpsUrl(string $url): ?string
    {
        $url = rtrim(trim($url), '/');

        return filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $url) === 1 ? $url : null;
    }

    /**
     * A short reason from an S3 error, without request details.
     */
    private function reason(\Throwable $e): string
    {
        $previous = $e->getPrevious() ?? $e;

        if (method_exists($previous, 'getAwsErrorMessage') && is_string($previous->getAwsErrorMessage())) {
            return Str::limit($previous->getAwsErrorMessage(), 200);
        }

        return Str::limit(Str::before($previous->getMessage(), "\n"), 200);
    }
}
