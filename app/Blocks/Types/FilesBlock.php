<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;

/**
 * A list of downloadable files (PDFs and images) from the media library.
 * Only public files are shown on the website.
 */
class FilesBlock extends BlockType
{
    public function type(): string
    {
        return 'files';
    }

    public function name(): string
    {
        return 'Downloads';
    }

    public function description(): string
    {
        return 'Links to files from the media library, such as PDFs, with their type and size.';
    }

    public function icon(): string
    {
        return 'heroicon-o-paper-clip';
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['heading' => null, 'files' => []];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:160'],
            'files' => ['required', 'array', 'list', 'min:1', 'max:24'],
            'files.*' => ['array:media_id,label,description'],
            'files.*.media_id' => ['required', 'integer', 'min:1'],
            'files.*.label' => ['nullable', 'string', 'max:160'],
            'files.*.description' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function mediaReferences(array $data): array
    {
        $references = [];

        foreach ($data['files'] ?? [] as $index => $file) {
            if (is_int($file['media_id'] ?? null)) {
                $references["files.{$index}.media_id"] = $file['media_id'];
            }
        }

        return $references;
    }

    public function plainText(array $data): string
    {
        $labels = array_map(fn ($file) => trim(($file['label'] ?? '').' '.($file['description'] ?? '')), $data['files'] ?? []);

        return trim(($data['heading'] ?? '').' '.implode(' ', $labels));
    }
}
