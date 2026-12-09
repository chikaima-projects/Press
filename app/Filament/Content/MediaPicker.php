<?php

namespace App\Filament\Content;

use App\Enums\MediaVisibility;
use App\Models\Media;
use App\Services\Media\MediaUploader;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Chooses an image from the media library, or uploads a new one through
 * MediaUploader (which checks the real file type and re-encodes images).
 */
final class MediaPicker
{
    public static function make(string $name, string $label = 'Image'): Select
    {
        return Select::make($name)
            ->label($label)
            ->searchable()
            ->allowHtml()
            ->native(false)
            ->getSearchResultsUsing(fn (string $search): array => self::options(
                self::images()->where(fn ($q) => $q->where('filename', 'like', "%{$search}%")->orWhere('alt_text', 'like', "%{$search}%"))->limit(30)->get(),
            ))
            ->options(fn (): array => self::options(self::images()->latest()->limit(30)->get()))
            ->getOptionLabelUsing(fn ($value): ?string => ($media = Media::find($value)) ? self::label($media) : null)
            ->createOptionForm([
                FileUpload::make('file')
                    ->label('Upload an image')
                    ->image()
                    ->required()
                    ->storeFiles(false)
                    ->maxSize((int) config('cms.media.max_upload_kb')),
                TextInput::make('alt_text')->label('Alternative text')->maxLength(300)
                    ->helperText('Describe the image for people who cannot see it. Leave empty if it is decorative.'),
            ])
            ->createOptionUsing(function (array $data): int {
                $file = $data['file'];
                $file = is_array($file) ? reset($file) : $file;

                /** @var TemporaryUploadedFile $file */
                return app(MediaUploader::class)->upload(Auth::user(), $file, MediaVisibility::Public, $data['alt_text'] ?? null)->id;
            });
    }

    /**
     * @return Builder<Media>
     */
    private static function images()
    {
        return Media::query()->where('visibility', MediaVisibility::Public->value)->where('mime_type', 'like', 'image/%');
    }

    /**
     * @param  iterable<Media>  $media
     * @return array<int, string>
     */
    private static function options(iterable $media): array
    {
        $options = [];

        foreach ($media as $item) {
            $options[$item->id] = self::label($item);
        }

        return $options;
    }

    private static function label(Media $media): string
    {
        return (string) new HtmlString(sprintf(
            '<span style="display:flex;align-items:center;gap:.5rem"><img src="%s" alt="" style="width:2rem;height:2rem;object-fit:cover;border-radius:.25rem"> %s</span>',
            e($media->url()),
            e($media->alt_text ?: $media->filename),
        ));
    }
}
