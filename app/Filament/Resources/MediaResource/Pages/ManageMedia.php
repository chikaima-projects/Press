<?php

namespace App\Filament\Resources\MediaResource\Pages;

use App\Enums\MediaVisibility;
use App\Filament\Resources\MediaResource;
use App\Models\Media;
use App\Services\Media\MediaUploader;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ManageMedia extends ManageRecords
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')
                ->label('Upload files')
                ->icon('heroicon-o-arrow-up-tray')
                ->visible(fn () => Auth::user()->can('create', Media::class))
                ->schema([
                    FileUpload::make('files')
                        ->multiple()
                        ->maxFiles(20)
                        ->required()
                        ->storeFiles(false)
                        ->acceptedFileTypes(array_keys((array) config('cms.media.allowed_types')))
                        ->maxSize((int) config('cms.media.max_upload_kb'))
                        ->helperText('Images (JPEG, PNG, GIF, WebP) and PDF documents. Images are re-encoded and their metadata removed.'),
                    Select::make('visibility')
                        ->options([
                            MediaVisibility::Public->value => 'Public: can be shown on the website',
                            MediaVisibility::Private->value => 'Private: only through short-lived signed links',
                        ])
                        ->default(MediaVisibility::Public->value)
                        ->selectablePlaceholder(false)
                        ->required(),
                    TextInput::make('alt_text')->label('Alternative text')->maxLength(300)
                        ->helperText('Applied to every uploaded image. You can change it per file later.'),
                ])
                ->action(function (array $data): void {
                    $uploaded = 0;
                    $errors = [];

                    foreach ((array) $data['files'] as $file) {
                        try {
                            app(MediaUploader::class)->upload(Auth::user(), $file, MediaVisibility::from($data['visibility']), $data['alt_text'] ?: null);
                            $uploaded++;
                        } catch (ValidationException $e) {
                            $errors[] = $file->getClientOriginalName().': '.$e->getMessage();
                        }
                    }

                    if ($uploaded > 0) {
                        Notification::make()->title("{$uploaded} file(s) uploaded")->success()->send();
                    }

                    if ($errors !== []) {
                        Notification::make()->title('Some files were rejected')->body(implode("\n", $errors))->danger()->persistent()->send();
                    }
                }),
        ];
    }
}
