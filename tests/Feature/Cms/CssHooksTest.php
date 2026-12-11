<?php

use App\Blocks\BlockRegistry;
use App\Filament\Content\BlockForm;
use App\Models\Page;
use App\Models\Post;
use App\Services\Content\ContentDraftService;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Hooks for the site's custom CSS: an HTML id and CSS classes on every
 * block, page and post, generated when the editor sets none.
 */
beforeEach(function () {
    $this->editor = cmsUser('editor');
    $this->registry = app(BlockRegistry::class);
});

function cssHookErrors(callable $callback): array
{
    try {
        $callback();
    } catch (ValidationException $e) {
        return $e->errors();
    }

    return [];
}

test('every block with its own element accepts an HTML id and CSS classes', function () {
    foreach ($this->registry->all() as $type) {
        $expected = $type->type() === 'reusable_section' ? [] : ['anchor', 'css_class'];

        expect(array_intersect(['anchor', 'css_class'], $type->settingControls()))->toBe($expected);
    }

    // The spacer never offered an anchor before; it gets both now.
    $blocks = $this->registry->validate([
        ['type' => 'spacer', 'settings' => ['anchor' => 'gap', 'css_class' => "  wide-gap \n  tall "]],
    ]);

    expect($blocks[0]['settings'])->toBe(['anchor' => 'gap', 'css_class' => 'wide-gap tall']);
});

test('invalid HTML ids and class names are rejected', function () {
    $errors = cssHookErrors(fn () => $this->registry->validate([
        ['type' => 'hero', 'data' => ['heading' => 'A'], 'settings' => ['anchor' => '1-bad']],
        ['type' => 'hero', 'data' => ['heading' => 'B'], 'settings' => ['css_class' => 'ok "><script']],
        ['type' => 'hero', 'data' => ['heading' => 'C'], 'settings' => ['css_class' => '9lives']],
    ]));

    expect($errors)->toHaveKeys(['blocks.0.settings.anchor', 'blocks.1.settings.css_class', 'blocks.2.settings.css_class']);
});

test('two blocks on a page cannot share an HTML id, even inside a section', function () {
    $errors = cssHookErrors(fn () => $this->registry->validate([
        ['type' => 'hero', 'data' => ['heading' => 'A'], 'settings' => ['anchor' => 'contact']],
        ['type' => 'section', 'data' => ['variant' => 'single', 'columns' => [
            ['blocks' => [['type' => 'rich_text', 'data' => ['content' => richText('B')], 'settings' => ['anchor' => 'contact']]]],
        ]]],
    ]));

    expect($errors)->toHaveKey('blocks.1.data.columns.0.blocks.0.settings.anchor');
});

test('a cloned block gets a new identifier when the form is saved', function () {
    $form = app(BlockForm::class);
    $hero = fn (string $heading) => ['type' => 'hero', 'data' => ['_id' => 'abc123', 'heading' => $heading, 'settings' => []]];

    $blocks = $form->fromForm(['one' => $hero('Original'), 'two' => $hero('Clone')]);

    expect($blocks[0]['id'])->toBe('abc123')
        ->and($blocks[1])->not->toHaveKey('id');

    // A second save starts afresh: the original keeps its identifier.
    expect($form->fromForm(['one' => $hero('Original')])[0]['id'])->toBe('abc123');
});

test('pages get a generated HTML id that the editor can replace', function () {
    $page = publishContent(Page::class, pageInput(), $this->editor);

    $this->get('/about-us')->assertOk()->assertInertia(fn (Assert $p) => $p
        ->where('page.css_id', "page-{$page->getKey()}")
        ->where('page.css_class', null)
        ->has('page.blocks.0.id'));

    publishContent(Page::class, pageInput(['slug' => 'styled', 'css_id' => 'landing', 'css_class' => ' dark   campaign ']), $this->editor);

    $this->get('/styled')->assertOk()->assertInertia(fn (Assert $p) => $p
        ->where('page.css_id', 'landing')
        ->where('page.css_class', 'dark campaign'));
});

test('posts get a generated HTML id that the editor can replace', function () {
    $post = publishContent(Post::class, postInput(), $this->editor);

    $this->get('/blog/first-post')->assertOk()->assertInertia(fn (Assert $p) => $p
        ->where('post.css_id', "post-{$post->getKey()}"));

    publishContent(Post::class, postInput(['slug' => 'second', 'css_id' => 'big-news']), $this->editor);

    $this->get('/blog/second')->assertOk()->assertInertia(fn (Assert $p) => $p->where('post.css_id', 'big-news'));
});

test('page and post HTML ids and classes are validated', function () {
    $errors = cssHookErrors(fn () => app(ContentDraftService::class)->create(
        $this->editor,
        Page::class,
        pageInput(['css_id' => 'Has Spaces', 'css_class' => 'ok bad!']),
    ));

    expect($errors)->toHaveKeys(['css_id', 'css_class']);
});
