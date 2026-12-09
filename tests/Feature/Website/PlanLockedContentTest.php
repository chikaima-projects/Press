<?php

use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\SubscriptionPlanResource\Pages\EditSubscriptionPlan;
use App\Models\CustomerSubscription;
use App\Models\Page;
use App\Models\Post;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Filament\Facades\Filament;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->gold = SubscriptionPlan::factory()->create(['is_active' => true, 'name' => 'Gold']);
    $this->silver = SubscriptionPlan::factory()->create(['is_active' => true, 'name' => 'Silver']);
    $this->member = User::factory()->create(['email_verified_at' => now()]);
});

function subscribe(User $user, SubscriptionPlan $plan, array $overrides = []): CustomerSubscription
{
    return CustomerSubscription::factory()->create(array_merge([
        'user_id' => $user->id,
        'plan_id' => $plan->id,
        'status' => 'active',
        'ended_at' => null,
        'canceled_at' => null,
        'current_period_end' => now()->addMonth(),
        'current_subscription_key' => 'user:'.$user->id,
    ], $overrides));
}

test('a page locked to a plan shows a teaser, never the content, to everyone else', function () {
    $page = publishContent(Page::class, pageInput(['seo' => ['description' => 'Members guide']]));
    $page->plans()->attach($this->gold);

    $response = $this->get('/about-us');

    $response->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->component('website/locked')
            ->where('title', 'About us')
            ->where('summary', 'Members guide')
            ->where('plans.0.name', 'Gold')
            ->count('plans', 1)
            ->where('signed_in', false)
            ->missing('page'));

    expect($response->getContent())->not->toContain('Hello world')
        ->and($response->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');

    subscribe($this->member, $this->silver);
    $this->actingAs($this->member)->get('/about-us')->assertInertia(fn (Assert $p) => $p->component('website/locked')->where('signed_in', true));
});

test('members on the plan see the content', function () {
    $page = publishContent(Page::class, pageInput());
    $page->plans()->attach([$this->gold->id, $this->silver->id]);
    subscribe($this->member, $this->silver);

    $this->actingAs($this->member)->get('/about-us')->assertInertia(fn (Assert $p) => $p->component('website/page')->where('page.title', 'About us'));
});

test('ended and expired subscriptions do not open locked content', function (array $state) {
    $page = publishContent(Page::class, pageInput());
    $page->plans()->attach($this->gold);
    subscribe($this->member, $this->gold, $state);

    $this->actingAs($this->member)->get('/about-us')->assertInertia(fn (Assert $p) => $p->component('website/locked'));
})->with([
    'canceled' => [['status' => 'canceled', 'ended_at' => now()->subDay()]],
    'period over' => [['current_period_end' => now()->subDays(10)]],
]);

test('subscribers only, with no plans picked, opens for any active plan', function () {
    publishContent(Page::class, pageInput(['visibility' => 'members']));

    $this->get('/about-us')->assertInertia(fn (Assert $p) => $p->component('website/locked')->where('any_plan', true));

    subscribe($this->member, $this->silver);
    $this->actingAs($this->member)->get('/about-us')->assertInertia(fn (Assert $p) => $p->component('website/page'));
});

test('staff who can edit the content always see it', function () {
    $page = publishContent(Page::class, pageInput());
    $page->plans()->attach($this->gold);

    $this->actingAs(cmsUser('editor'))->get('/about-us')->assertInertia(fn (Assert $p) => $p->component('website/page'));
});

test('locked posts stay out of the blog listing', function () {
    $post = publishContent(Post::class, postInput());
    publishContent(Post::class, postInput(['title' => 'Open post', 'slug' => 'open-post']));
    $post->plans()->attach($this->gold);

    $this->get('/blog')->assertInertia(fn (Assert $p) => $p->count('posts.data', 1)->where('posts.data.0.title', 'Open post'));
    $this->get('/blog/first-post')->assertInertia(fn (Assert $p) => $p->component('website/locked'));
});

test('editors pick the plans in the page editor', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $editor = cmsUser('editor');
    $page = publishContent(Page::class, pageInput(), $editor);

    Livewire::actingAs($editor)->test(EditPage::class, ['record' => $page->getKey()])
        ->assertSet('data.plan_ids', [])
        ->set('data.plan_ids', [$this->gold->id])
        ->call('save')
        ->assertHasNoErrors();

    expect($page->plans()->pluck('subscription_plans.id')->all())->toBe([$this->gold->id]);
});

test('super admins lock content from the plan form', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $page = publishContent(Page::class, pageInput());
    $post = publishContent(Post::class, postInput());

    Livewire::actingAs(cmsUser('admin'))->test(EditSubscriptionPlan::class, ['record' => $this->gold->getKey()])
        ->set('data.pages', [$page->id])
        ->set('data.posts', [$post->id])
        ->call('save')
        ->assertHasNoErrors();

    expect($this->gold->pages()->pluck('pages.id')->all())->toBe([$page->id])
        ->and($this->gold->posts()->pluck('posts.id')->all())->toBe([$post->id]);

    auth()->logout();
    $this->get('/about-us')->assertInertia(fn (Assert $p) => $p->component('website/locked'));
});
