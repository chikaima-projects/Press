<?php

use App\Support\JsonDocument;

test('documents with the same content match whatever order their keys come back in', function () {
    expect(JsonDocument::same(
        ['theme' => ['primary' => '#000', 'accent' => '#fff'], 'menus' => [['id' => 'a', 'name' => 'Main']]],
        ['menus' => [['name' => 'Main', 'id' => 'a']], 'theme' => ['accent' => '#fff', 'primary' => '#000']],
    ))->toBeTrue();
});

test('the order of list items still matters, and so do types', function () {
    expect(JsonDocument::same(['items' => ['a', 'b']], ['items' => ['b', 'a']]))->toBeFalse()
        ->and(JsonDocument::same(['n' => 1], ['n' => '1']))->toBeFalse();
});
