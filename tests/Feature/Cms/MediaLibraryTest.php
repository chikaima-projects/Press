<?php

use App\Enums\MediaVisibility;
use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use App\Services\Content\ContentDraftService;
use App\Services\Content\RevisionPruner;
use App\Services\Media\MediaLibrary;
use App\Services\Media\MediaUploader;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    $this->editor = cmsUser('editor');
    $this->uploader = app(MediaUploader::class);
});

function pngUpload(string $name = 'photo.png', int $width = 40, int $height = 30): UploadedFile
{
    $image = imagecreatetruecolor($width, $height);
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();

    return UploadedFile::fake()->createWithContent($name, $bytes);
}

function jpegWithExif(): UploadedFile
{
    $image = imagecreatetruecolor(20, 20);
    ob_start();
    imagejpeg($image);
    $jpeg = ob_get_clean();

    // Insert an APP1 Exif segment carrying a fake GPS marker after the SOI marker.
    $payload = "Exif\0\0".'GPS-LATITUDE-51.5007';
    $segment = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;

    return UploadedFile::fake()->createWithContent('camera.jpg', substr($jpeg, 0, 2).$segment.substr($jpeg, 2));
}

test('valid images are stored under a random name with their real type and size', function () {
    $media = $this->uploader->upload($this->editor, pngUpload('Holiday Snap.PNG'), altText: 'Beach');

    expect($media->mime_type)->toBe('image/png')
        ->and($media->extension)->toBe('png')
        ->and($media->filename)->toBe('Holiday Snap.png')
        ->and($media->width)->toBe(40)
        ->and($media->height)->toBe(30)
        ->and($media->alt_text)->toBe('Beach')
        ->and($media->uploaded_by)->toBe($this->editor->id)
        ->and($media->checksum)->toHaveLength(64)
        ->and($media->path)->toMatch('#^media/\d{4}/\d{2}/[0-9a-z]{26}\.png$#');

    Storage::disk('public')->assertExists($media->path);
});

test('the file type is detected from contents, not the name', function () {
    $media = $this->uploader->upload($this->editor, pngUpload('looks-like.jpg'));

    expect($media->mime_type)->toBe('image/png')->and($media->path)->toEndWith('.png');
});

test('disallowed files are rejected', function (UploadedFile $file) {
    $this->uploader->upload($this->editor, $file);
})->with([
    'php script named as image' => fn () => UploadedFile::fake()->createWithContent('shell.png', '<?php system($_GET["c"]); ?>'),
    'svg' => fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'html' => fn () => UploadedFile::fake()->createWithContent('page.html', '<html><body>hi</body></html>'),
    'executable' => fn () => UploadedFile::fake()->createWithContent('app.exe', "MZ\x90\x00".str_repeat("\x00", 64)),
    'truncated image' => fn () => UploadedFile::fake()->createWithContent('broken.png', "\x89PNG\r\n\x1a\n\0\0\0\rIHDR"),
    'fake pdf' => fn () => UploadedFile::fake()->createWithContent('doc.pdf', 'not really a pdf'),
])->throws(ValidationException::class);

test('files over the size limit are rejected', function () {
    config()->set('cms.media.max_upload_kb', 1);

    $this->uploader->upload($this->editor, UploadedFile::fake()->createWithContent('big.pdf', '%PDF-1.4'.str_repeat('x', 2048)));
})->throws(ValidationException::class);

test('images over the dimension limit are rejected', function () {
    config()->set('cms.media.max_image_width', 30);

    $this->uploader->upload($this->editor, pngUpload(width: 31));
})->throws(ValidationException::class);

test('embedded image metadata is stripped', function () {
    $file = jpegWithExif();
    expect(file_get_contents($file->getRealPath()))->toContain('GPS-LATITUDE');

    $media = $this->uploader->upload($this->editor, $file);

    expect(Storage::disk('public')->get($media->path))->not->toContain('GPS-LATITUDE');
});

test('pdf documents are accepted', function () {
    $media = $this->uploader->upload($this->editor, UploadedFile::fake()->createWithContent('guide.pdf', "%PDF-1.4\n%âãÏÓ\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"));

    expect($media->mime_type)->toBe('application/pdf')->and($media->width)->toBeNull();
});

test('private media is stored privately and only served through a signed url', function () {
    $media = $this->uploader->upload($this->editor, pngUpload(), MediaVisibility::Private);

    Storage::disk('local')->assertExists($media->path);
    Storage::disk('public')->assertMissing($media->path);

    $this->get($media->url())->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $this->get(route('media.private', $media))->assertForbidden();
    $this->get($media->url().'x')->assertForbidden();
});

test('public media cannot be fetched through the private route', function () {
    $media = $this->uploader->upload($this->editor, pngUpload());

    $this->get(URL::temporarySignedRoute('media.private', now()->addMinute(), ['media' => $media->id]))->assertNotFound();
});

test('users without permission cannot upload', function () {
    $this->uploader->upload(User::factory()->create(), pngUpload());
})->throws(AuthorizationException::class);

test('authors can upload but not delete media', function () {
    $author = cmsUser('author');
    $media = $this->uploader->upload($author, pngUpload());

    expect(fn () => app(MediaLibrary::class)->delete($author, $media))->toThrow(AuthorizationException::class);
});

test('media used by content cannot be deleted', function () {
    $media = $this->uploader->upload($this->editor, pngUpload());
    app(ContentDraftService::class)->create($this->editor, Page::class, pageInput(['featured_image_id' => $media->id]));

    expect(fn () => app(MediaLibrary::class)->delete($this->editor, $media))->toThrow(ValidationException::class);
    Storage::disk('public')->assertExists($media->path);

    // The database refuses too, even if application checks are bypassed.
    expect(fn () => Media::whereKey($media->id)->delete())->toThrow(QueryException::class);
})->skip(fn () => DB::connection()->getDriverName() === 'sqlite' && ! DB::selectOne('PRAGMA foreign_keys')->foreign_keys, 'Foreign keys are disabled');

test('unused media can be deleted along with its file', function () {
    $media = $this->uploader->upload($this->editor, pngUpload());

    app(MediaLibrary::class)->delete($this->editor, $media);

    expect(Media::find($media->id))->toBeNull();
    Storage::disk('public')->assertMissing($media->path);
});

test('media references are released when old revisions are pruned', function () {
    $media = $this->uploader->upload($this->editor, pngUpload());
    $drafts = app(ContentDraftService::class);
    $page = $drafts->create($this->editor, Page::class, pageInput(['featured_image_id' => $media->id]));

    $drafts->saveDraft($this->editor, $page->fresh(), pageInput(), $page->fresh()->lock_version);
    expect($media->isInUse())->toBeTrue();

    app(RevisionPruner::class)->prune(keep: 1);

    expect($media->fresh()->isInUse())->toBeFalse();
    app(MediaLibrary::class)->delete($this->editor, $media);
});
