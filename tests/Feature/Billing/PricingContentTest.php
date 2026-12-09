<?php

use App\Filament\Pages\PricingPage;
use App\Services\Billing\PricingContent;
use Filament\Facades\Filament;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('the pricing page shows the default questions until they are edited', function () {
    $this->get(route('pricing.show'))->assertInertia(fn (Assert $page) => $page
        ->where('content.heading', 'Simple, transparent pricing')
        ->where('content.faq.0.question', 'Can I change plans?')
        ->count('content.faq', 3));
});

test('super admins edit the pricing page heading and questions', function () {
    $this->actingAs(cmsUser('admin'));

    $this->get('/admin/pricing-page')->assertOk()->assertSee('Is there a contract?');

    Livewire::test(PricingPage::class)
        ->set('data.heading', 'Plans for every team')
        ->set('data.faq', [
            ['question' => 'Do you take transfers?', 'answer' => "Yes.\nSee checkout for details."],
        ])
        ->call('save')
        ->assertHasNoErrors();

    $this->get(route('pricing.show'))->assertInertia(fn (Assert $page) => $page
        ->where('content.heading', 'Plans for every team')
        ->count('content.faq', 1)
        ->where('content.faq.0.answer', "Yes.\nSee checkout for details."));
});

test('a question without an answer is refused', function () {
    $this->actingAs(cmsUser('admin'));

    Livewire::test(PricingPage::class)
        ->set('data.faq', [['question' => 'Half done?', 'answer' => '']])
        ->call('save')
        ->assertHasErrors();

    expect(app(PricingContent::class)->get()['faq'])->toHaveCount(3);
});

test('the questions can be hidden', function () {
    $this->actingAs(cmsUser('admin'));

    Livewire::test(PricingPage::class)->set('data.faq_enabled', false)->call('save');

    $this->get(route('pricing.show'))->assertInertia(fn (Assert $page) => $page->where('content.faq_enabled', false));
});

test('only people who manage plans can edit the pricing page', function (string $role) {
    $this->actingAs(cmsUser($role))->get('/admin/pricing-page')->assertForbidden();
})->with(['administrator', 'editor']);
