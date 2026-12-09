<?php

use App\Filament\Pages\SiteSettings;
use App\Models\Media;
use App\Services\Media\MediaStorage;
use App\Services\Media\MediaUploader;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

const R2_ACCOUNT = '0123456789abcdef0123456789abcdef';

function r2Settings(array $overrides = []): array
{
    return array_replace([
        'provider' => 'r2',
        'key' => 'r2-key',
        'secret' => 'r2-secret',
        'bucket' => 'site-media',
        'r2_account_id' => R2_ACCOUNT,
        'public_url' => 'https://media.example.com/',
    ], $overrides);
}

function saveStorageSettings(array $settings, bool $enabled = true): void
{
    setSetting('storage.cloud_enabled', $enabled ? 'true' : 'false');

    foreach ($settings as $key => $value) {
        setSetting('storage.'.$key, (string) $value);
    }

    app(MediaStorage::class)->apply();
}

function tinyPng(): UploadedFile
{
    $image = imagecreatetruecolor(12, 10);
    ob_start();
    imagepng($image);

    return UploadedFile::fake()->createWithContent('photo.png', (string) ob_get_clean());
}

test('cloudflare r2 settings become an s3 disk on the account endpoint', function () {
    $config = app(MediaStorage::class)->diskConfig(r2Settings());

    expect($config)->toMatchArray([
        'driver' => 's3',
        'bucket' => 'site-media',
        'region' => 'auto',
        'endpoint' => 'https://'.R2_ACCOUNT.'.r2.cloudflarestorage.com',
        'url' => 'https://media.example.com',
        'use_path_style_endpoint' => true,
        'throw' => true,
    ]);
});

test('amazon s3 and other providers are configured from their own fields', function () {
    $storage = app(MediaStorage::class);

    expect($storage->diskConfig(r2Settings(['provider' => 's3', 'region' => 'eu-west-2'])))
        ->toMatchArray(['region' => 'eu-west-2', 'endpoint' => null, 'use_path_style_endpoint' => false])
        ->and($storage->diskConfig(r2Settings(['provider' => 's3', 'region' => ''])))
        ->toMatchArray(['region' => 'us-east-1'])
        ->and($storage->diskConfig(r2Settings(['provider' => 'custom', 'endpoint' => 'https://nyc3.digitaloceanspaces.com', 'path_style' => 'true'])))
        ->toMatchArray(['endpoint' => 'https://nyc3.digitaloceanspaces.com', 'use_path_style_endpoint' => true]);
});

test('incomplete or invalid bucket details give no disk', function (array $overrides) {
    expect(app(MediaStorage::class)->diskConfig(r2Settings($overrides)))->toBeNull();
})->with([
    'no provider' => [['provider' => '']],
    'unknown provider' => [['provider' => 'ftp']],
    'no key' => [['key' => '']],
    'no secret' => [['secret' => ' ']],
    'no bucket' => [['bucket' => '']],
    'bad r2 account' => [['r2_account_id' => 'not-an-account']],
    'custom without endpoint' => [['provider' => 'custom', 'endpoint' => 'ftp://files']],
]);

test('switching cloud storage on sends new uploads to the bucket', function () {
    saveStorageSettings(r2Settings());
    Storage::fake(MediaStorage::DISK);

    $media = app(MediaUploader::class)->upload(cmsUser('editor'), tinyPng());

    expect($media->disk)->toBe(MediaStorage::DISK)
        ->and(app(MediaStorage::class)->active())->toBeTrue();
    Storage::disk(MediaStorage::DISK)->assertExists($media->path);
});

test('with cloud storage off the bucket stays readable but uploads stay on the server', function () {
    Storage::fake('public');
    saveStorageSettings(r2Settings(), enabled: false);

    $media = app(MediaUploader::class)->upload(cmsUser('editor'), tinyPng());

    expect($media->disk)->toBe('public')
        ->and(config('filesystems.disks.'.MediaStorage::DISK.'.bucket'))->toBe('site-media');
});

test('a failed bucket write is reported and saves nothing', function () {
    saveStorageSettings(r2Settings());

    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('put')->andThrow(new RuntimeException('Access Denied'));
    Storage::set(MediaStorage::DISK, $disk);

    expect(fn () => app(MediaUploader::class)->upload(cmsUser('editor'), tinyPng()))
        ->toThrow(ValidationException::class, 'The file could not be stored.');
    expect(Media::query()->count())->toBe(0);
});

test('media on a bucket whose settings were removed has no url instead of failing', function () {
    $media = Media::factory()->create(['disk' => 'removed-bucket']);

    expect($media->url())->toBe('');
});

test('admins can test the bucket before saving', function () {
    $this->actingAs(cmsUser('admin'));

    Livewire::test(SiteSettings::class)
        ->set('data.storage', r2Settings(['bucket' => '']))
        ->call('testStorage')
        ->assertNotified(__('message.storage_test_failed'));

    app()->instance(MediaStorage::class, new class extends MediaStorage
    {
        protected function build(array $config): Filesystem
        {
            return Storage::fake('probe');
        }
    });

    Livewire::test(SiteSettings::class)
        ->set('data.storage', r2Settings())
        ->call('testStorage')
        ->assertNotified(__('message.storage_test_passed'));

    expect(Storage::disk('probe')->allFiles())->toBe([]);
});
