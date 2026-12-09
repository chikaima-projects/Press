<?php

namespace App\Blocks\Concerns;

/**
 * Media references for blocks that keep a list of items, each with an
 * optional media_id.
 */
trait ListsMedia
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, int>
     */
    protected function listMedia(array $data, string $list): array
    {
        $references = [];

        foreach ($data[$list] ?? [] as $index => $item) {
            if (is_array($item) && is_int($item['media_id'] ?? null)) {
                $references["{$list}.{$index}.media_id"] = $item['media_id'];
            }
        }

        return $references;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     */
    protected function listText(array $data, string $list, array $fields): string
    {
        $parts = [$data['heading'] ?? '', $data['intro'] ?? ''];

        foreach ($data[$list] ?? [] as $item) {
            foreach ($fields as $field) {
                $parts[] = is_string($item[$field] ?? null) ? $item[$field] : '';
            }
        }

        return trim(preg_replace('/\s+/', ' ', implode(' ', $parts)) ?? '');
    }
}
