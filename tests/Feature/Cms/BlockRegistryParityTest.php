<?php

use App\Blocks\BlockRegistry;
use App\Blocks\Icons;

/**
 * Every block type the server accepts must have a React renderer, and the
 * other way round. The frontend registry is a plain object literal, so its
 * keys can be read without running JavaScript.
 *
 * @return list<string>
 */
function objectKeys(string $file, string $marker): array
{
    $source = file_get_contents(resource_path($file));
    $start = strpos($source, $marker);
    expect($start)->not->toBeFalse("{$marker} not found in {$file}");

    // The literal ends at the first closing brace in column 0; only its
    // top-level keys (indented one level) are collected.
    $body = substr($source, $start, strpos($source, "\n}", $start) - $start);
    preg_match_all("/^ {4}'?([a-z][a-z0-9_-]*)'?:/m", $body, $matches);

    return $matches[1];
}

test('every backend block type has a frontend renderer and vice versa', function () {
    $backend = array_keys(app(BlockRegistry::class)->all());
    $frontend = objectKeys('js/website/blocks/registry.ts', 'export const blockComponents');

    expect($frontend)->toEqualCanonicalizing($backend);
});

test('every block type has a public data contract in the TypeScript types', function () {
    $types = objectKeys('js/types/website.ts', 'export interface BlockDataMap');

    foreach (array_keys(app(BlockRegistry::class)->all()) as $type) {
        expect($types)->toContain($type);
    }
});

test('every icon editors can choose has a frontend icon', function () {
    expect(objectKeys('js/website/icons.ts', 'export const siteIcons'))->toEqualCanonicalizing(Icons::NAMES);
});
