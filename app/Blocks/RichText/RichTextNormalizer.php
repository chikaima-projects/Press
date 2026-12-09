<?php

namespace App\Blocks\RichText;

/**
 * Brings rich text produced by an editor (Filament's TipTap editor) into the
 * shape RichTextValidator accepts: alignment names are mapped, empty and
 * unsupported attributes and formatting are dropped, unsupported wrapper
 * nodes are unwrapped and unknown inline nodes removed. It never adds
 * anything, so the validator still has the final word.
 */
final class RichTextNormalizer
{
    private const ALIGN = ['start' => 'left', 'left' => 'left', 'center' => 'center', 'end' => 'right', 'right' => 'right', 'justify' => 'justify'];

    private const NODE_ATTRIBUTES = [
        'paragraph' => ['textAlign'],
        'heading' => ['level', 'textAlign'],
        'orderedList' => ['start', 'type'],
        'codeBlock' => ['language'],
        'tableHeader' => ['colspan', 'rowspan', 'colwidth'],
        'tableCell' => ['colspan', 'rowspan', 'colwidth'],
        'image' => ['media_id', 'alt'],
    ];

    private const NODES = [
        'doc', 'paragraph', 'heading', 'text', 'bulletList', 'orderedList', 'listItem', 'blockquote',
        'codeBlock', 'hardBreak', 'horizontalRule', 'table', 'tableRow', 'tableHeader', 'tableCell', 'image',
    ];

    private const MARKS = ['bold', 'italic', 'underline', 'strike', 'code', 'link'];

    /** Editor nodes whose children are kept when the node itself is not supported. */
    private const UNWRAP = ['details', 'detailsSummary', 'detailsContent', 'grid', 'gridColumn', 'lead', 'small'];

    /**
     * @return array<string, mixed>
     */
    public function normalize(mixed $document): array
    {
        if (is_string($document)) {
            $document = json_decode($document, true);
        }

        if (! is_array($document) || ($document['type'] ?? null) !== 'doc') {
            return ['type' => 'doc', 'content' => []];
        }

        return ['type' => 'doc', 'content' => $this->children($document['content'] ?? [])];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function children(mixed $nodes): array
    {
        $result = [];

        foreach (is_array($nodes) ? $nodes : [] as $node) {
            if (! is_array($node) || ! is_string($node['type'] ?? null)) {
                continue;
            }

            if (in_array($node['type'], self::UNWRAP, true)) {
                array_push($result, ...$this->children($node['content'] ?? []));
            } elseif (in_array($node['type'], self::NODES, true) && $node['type'] !== 'doc') {
                if ($normalized = $this->node($node)) {
                    $result[] = $normalized;
                }
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>|null
     */
    private function node(array $node): ?array
    {
        $type = $node['type'];

        if ($type === 'text') {
            if (! is_string($node['text'] ?? null) || $node['text'] === '') {
                return null;
            }

            $marks = $this->marks($node['marks'] ?? []);

            return array_filter(['type' => 'text', 'text' => $node['text'], 'marks' => $marks ?: null], fn ($v) => $v !== null);
        }

        if ($type === 'image' && ! is_int($node['attrs']['media_id'] ?? null)) {
            return null;
        }

        $result = ['type' => $type];

        if ($attrs = $this->attributes($type, $node['attrs'] ?? [])) {
            $result['attrs'] = $attrs;
        }

        if (isset($node['content'])) {
            $result['content'] = $this->children($node['content']);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(string $type, mixed $attrs): array
    {
        $allowed = self::NODE_ATTRIBUTES[$type] ?? [];
        $result = [];

        foreach ($allowed as $name) {
            $value = is_array($attrs) ? ($attrs[$name] ?? null) : null;

            $value = match ($name) {
                'textAlign' => is_string($value) && ($a = self::ALIGN[$value] ?? null) !== 'left' ? $a : null,
                'level' => is_numeric($value) ? max(2, min(6, (int) $value)) : null,
                'start' => is_numeric($value) && (int) $value > 1 ? (int) $value : null,
                'colspan', 'rowspan' => is_numeric($value) && (int) $value > 1 ? (int) $value : null,
                'colwidth' => is_array($value) && array_filter($value, 'is_int') === $value && $value !== [] ? array_values($value) : null,
                'type' => in_array($value, ['a', 'A', 'i', 'I'], true) ? $value : null,
                default => $value === '' ? null : $value,
            };

            if ($value !== null) {
                $result[$name] = $value;
            }
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function marks(mixed $marks): array
    {
        $result = [];

        foreach (is_array($marks) ? $marks : [] as $mark) {
            $type = is_array($mark) ? ($mark['type'] ?? null) : null;

            if (! in_array($type, self::MARKS, true)) {
                continue;
            }

            if ($type === 'link') {
                $href = $mark['attrs']['href'] ?? null;

                if (! is_string($href) || $href === '') {
                    continue;
                }

                $result[] = ['type' => 'link', 'attrs' => array_filter([
                    'href' => $href,
                    'target' => ($mark['attrs']['target'] ?? null) === '_blank' ? '_blank' : null,
                ])];

                continue;
            }

            $result[] = ['type' => $type];
        }

        return $result;
    }
}
