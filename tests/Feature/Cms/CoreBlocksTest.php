<?php

use App\Blocks\BlockRegistry;
use App\Support\VideoUrl;
use Illuminate\Validation\ValidationException;

function validCoreBlock(string $type, array $data, array $settings = []): array
{
    return app(BlockRegistry::class)->validate([['type' => $type, 'data' => $data, 'settings' => $settings]])[0];
}

function coreBlockErrors(string $type, array $data): array
{
    try {
        validCoreBlock($type, $data);
    } catch (ValidationException $e) {
        return array_keys($e->errors());
    }

    return [];
}

test('the new core blocks accept valid content', function (string $type, array $data) {
    expect(validCoreBlock($type, $data)['type'])->toBe($type);
})->with([
    'gallery' => ['gallery', ['images' => [['media_id' => 1, 'alt' => 'A', 'caption' => null]]]],
    'image and text' => ['image_text', ['media_id' => 1, 'heading' => 'Our story', 'text' => 'Since 2010', 'buttons' => [['label' => 'More', 'url' => '/about', 'style' => 'primary']]]],
    'feature grid' => ['feature_grid', ['items' => [['icon' => 'rocket', 'title' => 'Fast', 'link_label' => 'Read', 'link_url' => '#more']]]],
    'call to action' => ['call_to_action', ['heading' => 'Ready?', 'buttons' => [['label' => 'Contact', 'url' => 'mailto:hi@example.com', 'style' => 'primary']]]],
    'faq' => ['faq', ['items' => [['question' => 'Why?', 'answer' => 'Because.']]]],
    'testimonials' => ['testimonials', ['items' => [['quote' => 'Great', 'name' => 'Ada', 'media_id' => 2]]]],
    'video' => ['video', ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'Intro']],
    'spacer' => ['spacer', ['size' => 'lg', 'divider' => 'dashed']],
    'files' => ['files', ['heading' => 'Downloads', 'files' => [['media_id' => 1, 'label' => 'Price list']]]],
    'form' => ['form', ['form_id' => 1, 'heading' => 'Get in touch']],
]);

test('blocks reject unsafe or invalid content', function (string $type, array $data, string $field) {
    expect(coreBlockErrors($type, $data))->toContain("blocks.0.data.{$field}");
})->with([
    'javascript link in a button' => ['call_to_action', ['heading' => 'x', 'buttons' => [['label' => 'x', 'url' => 'javascript:alert(1)', 'style' => 'primary']]], 'buttons.0.url'],
    'call to action without buttons' => ['call_to_action', ['heading' => 'x', 'buttons' => []], 'buttons'],
    'unknown icon' => ['feature_grid', ['items' => [['icon' => 'skull', 'title' => 'x']]], 'items.0.icon'],
    'link without a label' => ['feature_grid', ['items' => [['title' => 'x', 'link_url' => '/a']]], 'items.0.link_label'],
    'non-video URL' => ['video', ['url' => 'https://evil.example.com/watch?v=dQw4w9WgXcQ', 'title' => 'x'], 'url'],
    'plain http video' => ['video', ['url' => 'http://www.youtube.com/watch?v=dQw4w9WgXcQ', 'title' => 'x'], 'url'],
    'empty gallery' => ['gallery', ['images' => []], 'images'],
    'too many faq items' => ['faq', ['items' => array_fill(0, 41, ['question' => 'q', 'answer' => 'a'])], 'items'],
    'unknown gallery image field' => ['gallery', ['images' => [['media_id' => 1, 'onclick' => 'x']]], 'images.0'],
    'empty downloads' => ['files', ['files' => []], 'files'],
    'unknown download field' => ['files', ['files' => [['media_id' => 1, 'href' => 'x']]], 'files.0'],
    'form without a form' => ['form', ['heading' => 'Contact'], 'form_id'],
]);

test('spacers only support width and visibility settings', function () {
    expect(fn () => validCoreBlock('spacer', [], ['background' => 'dark']))->toThrow(ValidationException::class);
    expect(validCoreBlock('spacer', [], ['visibility' => 'mobile'])['settings'])->toBe(['visibility' => 'mobile']);
});

test('media used by the new blocks is tracked', function () {
    $registry = app(BlockRegistry::class);
    $blocks = $registry->validate([
        ['type' => 'gallery', 'data' => ['images' => [['media_id' => 4], ['media_id' => 5]]]],
        ['type' => 'testimonials', 'data' => ['items' => [['quote' => 'q', 'name' => 'n', 'media_id' => 6]]]],
        ['type' => 'image_text', 'data' => ['media_id' => 7, 'heading' => 'h']],
    ]);

    expect(array_values($registry->mediaReferences($blocks)))->toBe([4, 5, 6, 7]);
});

test('video URLs are limited to YouTube and Vimeo with privacy-friendly embeds', function () {
    expect(VideoUrl::embedUrl('https://youtu.be/dQw4w9WgXcQ'))->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0')
        ->and(VideoUrl::embedUrl('https://vimeo.com/76979871'))->toBe('https://player.vimeo.com/video/76979871?dnt=1')
        ->and(VideoUrl::parse('https://www.youtube.com/embed/dQw4w9WgXcQ"><script>'))->toBeNull()
        ->and(VideoUrl::parse('https://youtube.com.evil.com/watch?v=dQw4w9WgXcQ'))->toBeNull();
});
