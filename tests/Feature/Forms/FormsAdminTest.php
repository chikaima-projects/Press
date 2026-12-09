<?php

use App\Filament\Resources\FormResource;
use App\Filament\Resources\FormResource\Pages\CreateForm;
use App\Filament\Resources\FormResource\Pages\EditForm;
use App\Filament\Resources\FormSubmissionResource;
use App\Filament\Resources\FormSubmissionResource\Pages\ManageSubmissions;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Services\Forms\SubmissionExport;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(cmsUser('administrator'));
});

/**
 * @param  array<string, mixed>  $overrides
 */
function storedSubmission(Form $form, array $data, array $overrides = []): FormSubmission
{
    return FormSubmission::query()->create([
        'form_id' => $form->id,
        'form_name' => $form->name,
        'form_version' => $form->version,
        'fields' => array_map(fn ($f) => ['key' => $f['key'], 'label' => $f['label'], 'type' => $f['type']], $form->fields),
        'data' => $data,
        'fingerprint' => hash('sha256', json_encode($data)),
        ...$overrides,
    ]);
}

function simpleForm(): Form
{
    return Form::query()->create([
        'name' => 'Contact us',
        'fields' => [
            ['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true, 'placeholder' => null, 'help' => null, 'options' => []],
            ['key' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => true, 'placeholder' => null, 'help' => null, 'options' => []],
        ],
    ]);
}

test('administrators manage forms and submissions; editors and authors cannot', function (string $role, int $status) {
    $this->actingAs(cmsUser($role));

    $this->get(FormResource::getUrl())->assertStatus($status);
    $this->get(FormSubmissionResource::getUrl())->assertStatus($status);
})->with([['administrator', 200], ['editor', 403], ['author', 403]]);

test('a new form starts with the fields for its type', function () {
    Livewire::test(CreateForm::class)
        ->fillForm(['name' => 'Newsletter', 'kind' => 'newsletter'])
        ->call('create')
        ->assertHasNoFormErrors();

    $form = Form::query()->sole();

    expect($form->kind)->toBe('newsletter')
        ->and(array_column($form->fields, 'type'))->toBe(['email', 'text', 'consent'])
        ->and($form->fields[2]['required'])->toBeTrue()
        ->and($form->version)->toBe(1);
});

test('saving a form checks its fields', function () {
    $form = simpleForm();

    Livewire::test(EditForm::class, ['record' => $form->getRouteKey()])
        ->fillForm(['kind' => 'newsletter', 'fields' => [['key' => 'name', 'type' => 'text', 'label' => 'Name', 'required' => true]]])
        ->call('save')
        ->assertHasErrors(['data.fields']);

    expect($form->fresh()->kind)->toBe('contact');
});

test('opening a submission marks it read and shows the answers', function () {
    $submission = storedSubmission(simpleForm(), ['name' => 'Ada', 'email' => 'ada@example.com']);

    Livewire::test(ManageSubmissions::class)
        ->assertCanSeeTableRecords([$submission])
        ->mountAction(TestAction::make('view')->table($submission))
        ->assertSee('ada@example.com');

    expect($submission->fresh()->status)->toBe('read')
        ->and($submission->fresh()->read_at)->not->toBeNull();
});

test('submissions can be searched, archived and deleted', function () {
    $form = simpleForm();
    $ada = storedSubmission($form, ['name' => 'Ada', 'email' => 'ada@example.com']);
    $bob = storedSubmission($form, ['name' => 'Bob', 'email' => 'bob@example.com']);

    Livewire::test(ManageSubmissions::class)
        ->searchTable('ADA@')
        ->assertCanSeeTableRecords([$ada])
        ->assertCanNotSeeTableRecords([$bob]);

    Livewire::test(ManageSubmissions::class)
        ->callAction(TestAction::make('archive')->table($ada))
        ->assertCanNotSeeTableRecords([$ada])
        ->set('activeTab', 'archived')
        ->assertCanSeeTableRecords([$ada]);

    Livewire::test(ManageSubmissions::class)->callAction(TestAction::make('delete')->table($bob));

    expect(FormSubmission::query()->pluck('id')->all())->toBe([$ada->id]);
});

test('the menu shows how many submissions are new', function () {
    $form = simpleForm();
    storedSubmission($form, ['name' => 'A', 'email' => 'a@example.com']);
    storedSubmission($form, ['name' => 'B', 'email' => 'b@example.com'], ['status' => 'read']);

    expect(FormSubmissionResource::getNavigationBadge())->toBe('1');
});

test('the CSV export has a column per field and cannot run formulas', function () {
    $form = simpleForm();
    storedSubmission($form, ['name' => '=HYPERLINK("http://evil.test","x")', 'email' => 'ada@example.com']);
    storedSubmission($form, ['name' => '-2+3', 'email' => '@bob']);

    $rows = app(SubmissionExport::class)->rows(FormSubmission::query()->orderBy('id')->get());

    expect($rows[0])->toBe(['Submitted', 'Form', 'Status', 'Name', 'Email', 'Consent given', 'Page'])
        ->and(SubmissionExport::safe($rows[1][3]))->toBe('\'=HYPERLINK("http://evil.test","x")')
        ->and(SubmissionExport::safe($rows[2][3]))->toBe("'-2+3")
        ->and(SubmissionExport::safe($rows[2][4]))->toBe("'@bob")
        ->and(SubmissionExport::safe('Ada'))->toBe('Ada');

    Livewire::test(ManageSubmissions::class)
        ->callAction('export')
        ->assertFileDownloaded('form-submissions-'.now()->format('Y-m-d').'.csv');
});

test('the CSV export follows the form filter', function () {
    $form = simpleForm();
    $other = simpleForm();
    storedSubmission($form, ['name' => 'Ada', 'email' => 'ada@example.com']);
    storedSubmission($other, ['name' => 'Bob', 'email' => 'bob@example.com']);

    $component = Livewire::test(ManageSubmissions::class)->filterTable('form', $form->id);

    expect($component->instance()->getFilteredSortedTableQuery()->count())->toBe(1);
});
