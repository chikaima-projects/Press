<?php

use App\Blocks\BlockRegistry;
use App\Extensions\AdminPanelExtensions;
use App\Extensions\Entitlements;
use App\Extensions\UnlimitedEntitlements;
use App\Filament\Pages\SiteSettings;
use App\Models\Setting;
use App\Models\User;
use App\Providers\Filament\AdminPanelProvider;
use App\Support\Features;
use Filament\Panel;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

/**
 * Bind a plan that leaves out the given features.
 *
 * @param  list<string>  $excluded
 */
function planWithout(array $excluded): void
{
    app()->instance(Entitlements::class, new class($excluded) implements Entitlements
    {
        /** @param list<string> $excluded */
        public function __construct(private array $excluded) {}

        public function allows(string $feature): bool
        {
            return ! in_array($feature, $this->excluded, true);
        }

        public function limit(string $resource): ?int
        {
            return null;
        }
    });
}

function storeFeature(string $key, bool $enabled): void
{
    Setting::updateOrCreate(
        ['key' => $key],
        ['value' => $enabled ? 'true' : 'false', 'type' => 'boolean', 'group' => 'features'],
    );
}

test('the open-source edition includes every feature without limits', function () {
    $entitlements = app(Entitlements::class);

    expect($entitlements)->toBeInstanceOf(UnlimitedEntitlements::class)
        ->and($entitlements->allows('billing'))->toBeTrue()
        ->and($entitlements->allows('ai_builder'))->toBeTrue()
        ->and($entitlements->limit('editors'))->toBeNull()
        ->and(Features::entitled('ai_builder'))->toBeTrue();

    foreach (Features::modules() as $module) {
        expect(Features::entitled($module))->toBeTrue();
    }
});

test('a module the plan leaves out stays off even when switched on', function () {
    storeFeature(Features::BLOG, true);
    planWithout(['blog']);

    expect(Features::enabled(Features::BLOG))->toBeFalse()
        ->and(Features::module('blog'))->toBeFalse()
        ->and(Features::forFrontend()['blog'])->toBeFalse()
        ->and(Features::entitledSetting(Features::BLOG))->toBeFalse();

    $this->get(route('website.feed'))->assertNotFound();

    // Other modules, and settings that are not modules, are unaffected.
    expect(Features::enabled(Features::CONTACT_FORMS))->toBeTrue()
        ->and(Features::entitledSetting('features.maintenance_mode'))->toBeTrue();
});

test('plan limits on member accounts also turn off registration and billing', function () {
    config()->set('billing.enabled', true);
    storeFeature(Features::MEMBER_ACCOUNTS, true);
    storeFeature(Features::REGISTRATION, true);
    storeFeature(Features::BILLING, true);
    planWithout(['member_accounts']);

    expect(Features::memberAccounts())->toBeFalse()
        ->and(Features::enabled(Features::REGISTRATION))->toBeFalse()
        ->and(Features::billing())->toBeFalse();
});

test('site settings locks module switches the plan leaves out', function () {
    Gate::before(fn () => true);
    $this->actingAs(User::factory()->create());
    planWithout(['billing']);

    Livewire::test(SiteSettings::class)
        ->assertFormFieldIsDisabled('data.features.billing')
        ->assertFormFieldIsEnabled('data.features.blog')
        ->assertSee(__('message.not_in_plan'));
});

test('packages can extend the admin panel', function () {
    $extensions = app(AdminPanelExtensions::class);
    $seen = [];

    $extensions->extend(function (Panel $panel) use (&$seen) {
        $seen[] = 'first:'.$panel->getId();
    });
    $extensions->extend(function (Panel $panel) use (&$seen) {
        $seen[] = 'second';
    });

    // Registered once, shared by every resolution.
    expect(app(AdminPanelExtensions::class))->toBe($extensions);

    $panel = (new AdminPanelProvider(app()))->panel(Panel::make());

    expect($seen)->toBe(['first:admin', 'second'])
        ->and($panel->getId())->toBe('admin');
});

test('every block type has a complete JSON-safe description', function () {
    $registry = app(BlockRegistry::class);
    $descriptions = $registry->describe();

    expect(array_column($descriptions, 'type'))->toBe(array_keys($registry->all()))
        ->and(json_encode($descriptions, JSON_THROW_ON_ERROR))->toBeString();

    foreach ($descriptions as $description) {
        $type = $registry->get($description['type']);

        expect($description['fields'])->toBe($type->allowedFields())
            ->and(array_keys($description['rules']))->toBe(array_keys($type->rules()))
            ->and(array_keys($description['settings_rules']))->toBe($type->settingControls());

        foreach ([...$description['rules'], ...$description['settings_rules']] as $rules) {
            expect($rules)->toBeList()->each->toBeString();
        }
    }

    $hero = collect($descriptions)->firstWhere('type', 'hero');
    expect($hero['rules']['heading'])->toBe(['required', 'string', 'max:160'])
        ->and($hero['rules']['variant'])->toContain('in:"centered","split","background_image"');
});
