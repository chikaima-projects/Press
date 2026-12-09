<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use App\Blocks\RichText\RichTextValidator;

class RichTextBlock extends BlockType
{
    public function __construct(private readonly RichTextValidator $validator) {}

    public function type(): string
    {
        return 'rich_text';
    }

    public function name(): string
    {
        return 'Rich text';
    }

    public function description(): string
    {
        return 'Formatted editorial text: headings, lists, quotes, links, tables, code and images.';
    }

    public function icon(): string
    {
        return 'heroicon-o-document-text';
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'padding', 'width', 'visibility'];
    }

    public function defaults(): array
    {
        return ['content' => ['type' => 'doc', 'content' => []]];
    }

    public function rules(): array
    {
        return [
            'content' => ['required', 'array'],
        ];
    }

    public function validateData(array $data): array
    {
        $errors = [];

        foreach ($this->validator->validate($data['content'] ?? null) as $path => $message) {
            $errors[rtrim("content.{$path}", '.')] = $message;
        }

        return $errors;
    }

    public function mediaReferences(array $data): array
    {
        $references = [];

        foreach ($this->validator->mediaReferences($data['content'] ?? []) as $path => $id) {
            $references["content.{$path}"] = $id;
        }

        return $references;
    }

    public function plainText(array $data): string
    {
        return $this->validator->plainText($data['content'] ?? []);
    }
}
