<?php

use App\Blocks\RichText\RichTextNormalizer;

function normalized(array $content): array
{
    return (new RichTextNormalizer)->normalize(['type' => 'doc', 'content' => $content])['content'];
}

test('invalid documents become an empty document', function () {
    expect((new RichTextNormalizer)->normalize(null))->toBe(['type' => 'doc', 'content' => []])
        ->and((new RichTextNormalizer)->normalize('not json'))->toBe(['type' => 'doc', 'content' => []])
        ->and((new RichTextNormalizer)->normalize(['type' => 'paragraph']))->toBe(['type' => 'doc', 'content' => []]);
});

test('json strings are decoded', function () {
    $doc = json_encode(['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Hi']]]]]);

    expect((new RichTextNormalizer)->normalize($doc)['content'][0]['content'][0]['text'])->toBe('Hi');
});

test('alignment is mapped, left is the default and empty attributes are dropped', function () {
    expect(normalized([
        ['type' => 'paragraph', 'attrs' => ['textAlign' => 'end', 'class' => 'x']],
        ['type' => 'paragraph', 'attrs' => ['textAlign' => null]],
        ['type' => 'heading', 'attrs' => ['level' => 1, 'textAlign' => 'start']],
    ]))->toBe([
        ['type' => 'paragraph', 'attrs' => ['textAlign' => 'right']],
        ['type' => 'paragraph'],
        ['type' => 'heading', 'attrs' => ['level' => 2]],
    ]);
});

test('unsupported marks and nodes are removed and wrappers unwrapped', function () {
    expect(normalized([
        ['type' => 'details', 'content' => [['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'italic'], ['type' => 'textColor', 'attrs' => ['color' => 'red']]]],
            ['type' => 'mention', 'attrs' => ['id' => 1]],
        ]]]],
        ['type' => 'iframe', 'attrs' => ['src' => 'https://evil.test']],
    ]))->toBe([
        ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'italic']]]]],
    ]);
});
