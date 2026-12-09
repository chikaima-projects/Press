<?php

namespace App\Blocks\Types;

use App\Blocks\BlockType;
use Illuminate\Validation\Rule;

/**
 * Container with a predefined column layout. Sections can hold any
 * non-container block, but cannot be nested inside each other.
 */
class SectionBlock extends BlockType
{
    public const COLUMN_COUNTS = [
        'single' => 1,
        'two_equal' => 2,
        'two_asymmetric' => 2,
        'three' => 3,
    ];

    public function type(): string
    {
        return 'section';
    }

    public function name(): string
    {
        return 'Section';
    }

    public function description(): string
    {
        return 'Groups blocks into one, two or three columns.';
    }

    public function icon(): string
    {
        return 'heroicon-o-view-columns';
    }

    public function variants(): array
    {
        return array_keys(self::COLUMN_COUNTS);
    }

    public function controls(): array
    {
        return ['anchor', 'background', 'text_color', 'padding', 'width', 'visibility'];
    }

    public function isContainer(): bool
    {
        return true;
    }

    public function defaults(): array
    {
        return [
            'variant' => 'single',
            'columns' => [['blocks' => []]],
        ];
    }

    public function rules(): array
    {
        return [
            'variant' => ['required', Rule::in($this->variants())],
            'columns' => ['required', 'array', 'list', 'min:1', 'max:3'],
            'columns.*' => ['array:blocks'],
            'columns.*.blocks' => ['present', 'array', 'list'],
        ];
    }

    public function validateData(array $data): array
    {
        $expected = self::COLUMN_COUNTS[$data['variant'] ?? ''] ?? null;

        if ($expected !== null && is_array($data['columns'] ?? null) && count($data['columns']) !== $expected) {
            return ['columns' => "This layout needs exactly {$expected} column(s)."];
        }

        return [];
    }

    public function childBlockLists(array $data): array
    {
        $lists = [];

        foreach ($data['columns'] ?? [] as $index => $column) {
            $lists["columns.{$index}.blocks"] = $column['blocks'] ?? [];
        }

        return $lists;
    }
}
