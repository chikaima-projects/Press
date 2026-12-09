<?php

use App\Blocks\BlockRegistry;
use App\Enums\ContentVisibility;
use App\Enums\MediaVisibility;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\PlanPrice;
use App\Models\Post;
use App\Models\SubscriptionPlan;
use App\Services\Content\ContentDraftService;
use App\Services\Design\SiteDesignService;
use App\Support\Features;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function siteBlockErrors(string $type, array $data): array
{
    try {
        app(BlockRegistry::class)->validate([['type' => $type, 'data' => $data]]);
    } catch (ValidationException $e) {
        return array_keys($e->errors());
    }

    return [];
}

/** Publish a page holding these blocks and return the blocks visitors get. */
function shownBlocks(array $blocks, string $slug = 'blocks-page'): array
{
    publishContent(Page::class, pageInput(['slug' => $slug, 'blocks' => $blocks]));

    $shown = [];
    test()->get('/'.$slug)->assertOk()->assertInertia(function (Assert $page) use (&$shown) {
        $shown = $page->toArray()['props']['page']['blocks'];
    });

    return $shown;
}

function heading(string $text, int $level = 2): array
{
    return ['type' => 'heading', 'attrs' => ['level' => $level], 'content' => [['type' => 'text', 'text' => $text]]];
}

function openingDays(array $overrides = []): array
{
    $days = [];
    foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $i => $day) {
        $days[] = array_replace(['day' => $day, 'closed' => $i >= 5, 'opens' => '09:00', 'closes' => '17:00'], $overrides[$i] ?? []);
    }

    return $days;
}

test('the business, publishing and pricing blocks accept valid content', function (string $type, array $data) {
    expect(siteBlockErrors($type, $data))->toBe([]);
})->with([
    'services' => ['services', ['items' => [['icon' => 'rocket', 'title' => 'Websites', 'price' => 'From £900', 'link_label' => 'Book', 'link_url' => '/contact']]]],
    'team' => ['team', ['members' => [['name' => 'Ada', 'role' => 'Founder', 'media_id' => 3, 'links' => [['network' => 'linkedin', 'url' => 'https://linkedin.com/in/ada']]]]]],
    'logos' => ['logos', ['logos' => [['media_id' => 1, 'name' => 'Acme', 'url' => 'https://acme.test']]]],
    'stats' => ['stats', ['items' => [['value' => '98.5', 'suffix' => '%', 'label' => 'Happy clients'], ['value' => 1200, 'label' => 'Projects']]]],
    'portfolio' => ['portfolio', ['projects' => [['media_id' => 1, 'title' => 'Bakery rebrand', 'category' => 'Branding']]]],
    'contact details from the footer' => ['contact_details', ['source' => 'site']],
    'contact details entered here' => ['contact_details', ['source' => 'custom', 'phone' => '+44 (0)20 7946 0000', 'map_url' => 'https://maps.example.com/x']],
    'opening hours' => ['opening_hours', ['days' => openingDays()]],
    'social links' => ['social_links', ['source' => 'custom', 'links' => [['network' => 'instagram', 'url' => 'https://instagram.com/bakery']]]],
    'announcement' => ['announcement', ['text' => 'We are closed on Monday.', 'tone' => 'warning', 'icon' => 'calendar']],
    'latest posts' => ['post_list', ['source' => 'latest', 'count' => 3]],
    'chosen posts' => ['post_list', ['source' => 'selected', 'post_ids' => [3, 1], 'count' => 3]],
    'author' => ['author', ['name' => 'Ada', 'bio' => 'Writes about baking.', 'media_id' => 2]],
    'table of contents' => ['table_of_contents', ['depth' => 2]],
    'pricing table' => ['pricing_table', ['plan_ids' => [1, 2], 'interval' => 'annually']],
]);

test('they reject unsafe or incomplete content', function (string $type, array $data, string $field) {
    expect(siteBlockErrors($type, $data))->toContain("blocks.0.data.{$field}");
})->with([
    'script link on a service' => ['services', ['items' => [['title' => 'x', 'link_label' => 'x', 'link_url' => 'javascript:alert(1)']]], 'items.0.link_url'],
    'unknown network for a person' => ['team', ['members' => [['name' => 'Ada', 'links' => [['network' => 'myspace', 'url' => 'https://x.test']]]]], 'members.0.links.0.network'],
    'script link for a person' => ['team', ['members' => [['name' => 'Ada', 'links' => [['network' => 'website', 'url' => 'javascript:alert(1)']]]]], 'members.0.links.0.url'],
    'logo without a name' => ['logos', ['logos' => [['media_id' => 1]]], 'logos.0.name'],
    'number with three decimals' => ['stats', ['items' => [['value' => '1.234', 'label' => 'x']]], 'items.0.value'],
    'negative number' => ['stats', ['items' => [['value' => -1, 'label' => 'x']]], 'items.0.value'],
    'project without an image' => ['portfolio', ['projects' => [['title' => 'x']]], 'projects.0.media_id'],
    'contact details with nothing' => ['contact_details', ['source' => 'custom'], 'email'],
    'letters in a phone number' => ['contact_details', ['source' => 'custom', 'phone' => 'call me'], 'phone'],
    'plain http map link' => ['contact_details', ['source' => 'site', 'map_url' => 'http://maps.example.com'], 'map_url'],
    'closing before opening' => ['opening_hours', ['days' => openingDays([['opens' => '17:00', 'closes' => '09:00']])], 'days.0.closes'],
    'open day without times' => ['opening_hours', ['days' => openingDays([['opens' => null]])], 'days.0.opens'],
    'days out of order' => ['opening_hours', ['days' => array_reverse(openingDays())], 'days.0.day'],
    'six days' => ['opening_hours', ['days' => array_slice(openingDays(), 0, 6)], 'days'],
    'own social links without links' => ['social_links', ['source' => 'custom', 'links' => []], 'links'],
    'unknown announcement tone' => ['announcement', ['text' => 'x', 'tone' => 'red'], 'tone'],
    'category posts without a category' => ['post_list', ['source' => 'category', 'count' => 3], 'category_id'],
    'chosen posts without posts' => ['post_list', ['source' => 'selected', 'count' => 3], 'post_ids'],
    'too many posts' => ['post_list', ['source' => 'latest', 'count' => 13], 'count'],
    'author without a name' => ['author', ['bio' => 'x'], 'name'],
    'pricing with an unknown period' => ['pricing_table', ['interval' => 'weekly'], 'interval'],
]);

test('photos, logos and project images are tracked as media in use', function () {
    $registry = app(BlockRegistry::class);
    $blocks = $registry->validate([
        ['type' => 'team', 'data' => ['members' => [['name' => 'A', 'media_id' => 4], ['name' => 'B']]]],
        ['type' => 'logos', 'data' => ['logos' => [['media_id' => 5, 'name' => 'Acme']]]],
        ['type' => 'portfolio', 'data' => ['projects' => [['media_id' => 6, 'title' => 'P']]]],
        ['type' => 'author', 'data' => ['name' => 'Ada', 'media_id' => 7]],
    ]);

    expect(array_values($registry->mediaReferences($blocks)))->toBe([4, 5, 6, 7]);
});

test('blog post blocks only list live, public posts and hide when the blog is off', function () {
    $editor = cmsUser('editor');
    publishContent(Post::class, postInput(['title' => 'Public one', 'slug' => 'public-one']), $editor);
    publishContent(Post::class, postInput(['title' => 'Members only', 'slug' => 'members-only', 'visibility' => ContentVisibility::Members->value]), $editor);
    app(ContentDraftService::class)->create($editor, Post::class, postInput(['title' => 'Draft', 'slug' => 'draft-post']));
    $locked = publishContent(Post::class, postInput(['title' => 'Plan only', 'slug' => 'plan-only']), $editor);
    $locked->plans()->attach(SubscriptionPlan::factory()->create());

    $blocks = shownBlocks([['type' => 'post_list', 'data' => ['source' => 'latest', 'count' => 6]]]);

    expect(array_column($blocks[0]['data']['posts'], 'title'))->toBe(['Public one'])
        ->and($blocks[0]['data']['more']['url'])->toBe('/blog');

    setSetting(Features::BLOG, 'false');

    $this->get('/blocks-page')->assertInertia(fn (Assert $page) => $page->has('page.blocks', 0));
});

test('chosen posts keep their order, and category and featured posts are filtered', function () {
    $editor = cmsUser('editor');
    $news = Category::query()->create(['name' => 'News', 'slug' => 'news']);
    $a = publishContent(Post::class, postInput(['title' => 'A', 'slug' => 'a', 'category_ids' => [$news->id]]), $editor);
    $b = publishContent(Post::class, postInput(['title' => 'B', 'slug' => 'b', 'featured' => true]), $editor);
    $c = publishContent(Post::class, postInput(['title' => 'C', 'slug' => 'c']), $editor);

    $blocks = shownBlocks([
        ['type' => 'post_list', 'data' => ['source' => 'selected', 'post_ids' => [$c->id, $a->id, $b->id], 'count' => 3]],
        ['type' => 'post_list', 'data' => ['source' => 'category', 'category_id' => $news->id, 'count' => 3]],
        ['type' => 'post_list', 'data' => ['source' => 'featured', 'count' => 3, 'show_more_link' => false]],
        ['type' => 'post_list', 'data' => ['source' => 'related', 'count' => 3]],
    ]);

    // Related posts need a post being read, so a page leaves that block out.
    expect($blocks)->toHaveCount(3)
        ->and(array_column($blocks[0]['data']['posts'], 'title'))->toBe(['C', 'A', 'B'])
        ->and(array_column($blocks[1]['data']['posts'], 'title'))->toBe(['A'])
        ->and($blocks[1]['data']['more'])->toBe(['label' => 'More in News', 'url' => '/blog/category/news'])
        ->and(array_column($blocks[2]['data']['posts'], 'title'))->toBe(['B'])
        ->and($blocks[2]['data']['more'])->toBeNull();
});

test('related posts on a blog post share a category and leave out the post itself', function () {
    $editor = cmsUser('editor');
    $news = Category::query()->create(['name' => 'News', 'slug' => 'news']);
    publishContent(Post::class, postInput(['title' => 'Sibling', 'slug' => 'sibling', 'category_ids' => [$news->id]]), $editor);
    publishContent(Post::class, postInput(['title' => 'Unrelated', 'slug' => 'unrelated']), $editor);
    publishContent(Post::class, postInput(['title' => 'Reading', 'slug' => 'reading', 'category_ids' => [$news->id], 'blocks' => [
        ['type' => 'rich_text', 'data' => ['content' => richText('Body')]],
        ['type' => 'post_list', 'data' => ['source' => 'related', 'count' => 3]],
    ]]), $editor);

    $this->get('/blog/reading')->assertInertia(fn (Assert $page) => $page
        ->where('post.blocks.1.type', 'post_list')
        ->where('post.blocks.1.data.posts.0.title', 'Sibling')
        ->has('post.blocks.1.data.posts', 1)
        ->where('post.blocks.1.data.more', null));
});

test('a table of contents lists the headings on the whole page, and hides when there are none', function () {
    $blocks = shownBlocks([
        ['type' => 'table_of_contents', 'data' => ['depth' => 2]],
        ['type' => 'rich_text', 'data' => ['content' => ['type' => 'doc', 'content' => [heading('Getting started'), heading('Details', 3), heading('Pricing')]]]],
        ['type' => 'section', 'data' => ['variant' => 'single', 'columns' => [['blocks' => [['type' => 'table_of_contents', 'data' => ['depth' => 3]]]]]]],
    ]);

    expect(array_column($blocks[0]['data']['headings'], 'text'))->toBe(['Getting started', 'Pricing'])
        ->and(array_column($blocks[2]['data']['columns'][0]['blocks'][0]['data']['headings'], 'text'))->toBe(['Getting started', 'Details', 'Pricing'])
        ->and($blocks[0]['data']['headings'][0]['id'])->toBeString()->not->toBe('');

    expect(shownBlocks([['type' => 'table_of_contents', 'data' => ['depth' => 3]]], 'no-headings'))->toBe([]);
});

test('contact details and social links can reuse the footer', function () {
    $admin = cmsUser('administrator');
    $design = app(SiteDesignService::class);
    $draft = $design->draft();
    $draft['footer']['contact'] = ['email' => 'hello@bakery.test', 'phone' => '+44 20 7946 0000', 'address' => "1 High Street\nLondon"];
    $draft['footer']['social'] = [['network' => 'instagram', 'url' => 'https://instagram.com/bakery']];
    $state = $design->saveDraft($admin, $draft, $design->state()->lock_version);
    $design->publish($admin, $state->lock_version);

    $blocks = shownBlocks([
        ['type' => 'contact_details', 'data' => ['source' => 'site', 'map_url' => 'https://maps.example.com/x']],
        ['type' => 'social_links', 'data' => ['source' => 'site']],
        ['type' => 'contact_details', 'data' => ['source' => 'custom', 'email' => 'shop@bakery.test']],
    ]);

    expect($blocks[0]['data'])->toMatchArray(['email' => 'hello@bakery.test', 'address' => "1 High Street\nLondon", 'map_url' => 'https://maps.example.com/x'])
        ->and($blocks[1]['data']['links'])->toBe([['network' => 'instagram', 'url' => 'https://instagram.com/bakery']])
        ->and($blocks[2]['data'])->toMatchArray(['email' => 'shop@bakery.test', 'phone' => null]);
});

test('footer-based blocks hide when the footer has nothing to show', function () {
    expect(shownBlocks([
        ['type' => 'contact_details', 'data' => ['source' => 'site']],
        ['type' => 'social_links', 'data' => ['source' => 'site']],
    ]))->toBe([]);
});

test('the pricing table reads live plan prices and hides while billing is off', function () {
    config()->set('billing.enabled', true);
    setSetting(Features::BILLING, 'true');
    setSetting(Features::MEMBER_ACCOUNTS, 'true');

    $starter = SubscriptionPlan::factory()->create(['name' => 'Starter', 'sort_order' => 1]);
    PlanPrice::factory()->create(['plan_id' => $starter->id, 'interval' => 'monthly', 'amount' => 900, 'is_active' => true]);
    $pro = SubscriptionPlan::factory()->create(['name' => 'Pro', 'sort_order' => 2, 'is_most_popular' => true]);
    PlanPrice::factory()->create(['plan_id' => $pro->id, 'interval' => 'monthly', 'amount' => 2900, 'is_active' => true]);
    PlanPrice::factory()->create(['plan_id' => $pro->id, 'interval' => 'annually', 'amount' => 29000, 'is_active' => true]);
    SubscriptionPlan::factory()->inactive()->create(['name' => 'Old']);
    $pro->features()->create(['feature_key' => 'projects', 'feature_name' => 'Projects', 'value' => 'unlimited']);

    $blocks = shownBlocks([['type' => 'pricing_table', 'data' => ['interval' => 'annually']]]);
    $table = $blocks[0]['data'];

    expect(array_column($table['plans'], 'name'))->toBe(['Starter', 'Pro'])
        ->and($table['intervals'])->toBe(['monthly', 'annually'])
        ->and($table['interval'])->toBe('annually')
        ->and($table['plans'][1]['prices']['annually']['amount'])->toBe(29000)
        ->and($table['plans'][1]['popular'])->toBeTrue()
        ->and($table['plans'][1]['features'][0])->toBe(['name' => 'Projects', 'value' => 'unlimited', 'included' => true]);

    // A price change shows straight away: nothing is copied into the page.
    $starter->prices()->update(['amount' => 1200]);
    $this->get('/blocks-page')->assertInertia(fn (Assert $page) => $page->where('page.blocks.0.data.plans.0.prices.monthly.amount', 1200));

    setSetting(Features::BILLING, 'false');
    $this->get('/blocks-page')->assertInertia(fn (Assert $page) => $page->has('page.blocks', 0));
});

test('a pricing table limited to chosen plans keeps their order', function () {
    config()->set('billing.enabled', true);
    setSetting(Features::BILLING, 'true');
    setSetting(Features::MEMBER_ACCOUNTS, 'true');

    $plans = collect(['One', 'Two', 'Three'])->map(function (string $name, int $i) {
        $plan = SubscriptionPlan::factory()->create(['name' => $name, 'sort_order' => $i]);
        PlanPrice::factory()->create(['plan_id' => $plan->id, 'interval' => 'monthly', 'amount' => 100 * ($i + 1), 'is_active' => true]);

        return $plan;
    });

    $blocks = shownBlocks([['type' => 'pricing_table', 'data' => ['plan_ids' => [$plans[2]->id, $plans[0]->id], 'interval' => 'annually']]]);

    expect(array_column($blocks[0]['data']['plans'], 'name'))->toBe(['Three', 'One'])
        ->and($blocks[0]['data']['interval'])->toBe('monthly');
});

test('the remaining blocks reach visitors in their public shape', function () {
    $logo = Media::factory()->create(['visibility' => MediaVisibility::Private->value]);
    $blocks = shownBlocks([
        ['type' => 'services', 'data' => ['items' => [['icon' => 'sparkles', 'title' => 'Cakes', 'price' => 'From £40']]]],
        ['type' => 'stats', 'data' => ['items' => [['value' => '98.50', 'suffix' => '%', 'label' => 'Happy']]]],
        ['type' => 'opening_hours', 'data' => ['days' => openingDays()]],
        ['type' => 'announcement', 'data' => ['text' => 'Closed Monday', 'tone' => 'info', 'link_label' => 'Hours', 'link_url' => '#hours']],
        ['type' => 'author', 'data' => ['name' => 'Ada']],
        // A private logo never reaches the website, so the block is left out.
        ['type' => 'logos', 'data' => ['logos' => [['media_id' => $logo->id, 'name' => 'Private']]]],
    ]);

    expect($blocks)->toHaveCount(5)
        ->and($blocks[0]['data']['items'][0])->toMatchArray(['icon' => 'gem', 'price' => 'From £40'])
        ->and($blocks[1]['data']['items'][0])->toMatchArray(['value' => 98.5, 'decimals' => 1])
        ->and($blocks[2]['data']['days'][6])->toBe(['day' => 'sunday', 'closed' => true, 'opens' => null, 'closes' => null])
        ->and($blocks[3]['data']['link'])->toBe(['label' => 'Hours', 'url' => '#hours'])
        ->and($blocks[4]['data']['image'])->toBeNull();
});
