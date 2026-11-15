<?php

declare(strict_types=1);

use App\Filament\Clusters\Settings\Resources\EmailTemplates\EmailTemplateResource;
use App\Filament\Clusters\Settings\Resources\EmailTemplates\Pages\EditEmailTemplate;
use App\Filament\Clusters\Settings\Resources\NotificationRules\Pages\ManageNotificationRules;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\NotificationRule;
use App\Settings\MailSettings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

// M10 (9.3 / 9.4): the email-template editor (preview, insert variable, send test) and the rules admin.

final class TrackGFailingTransport extends AbstractTransport
{
    protected function doSend(SentMessage $message): void
    {
        throw new TransportException('Expected response code "250" but got code "535", with message "535 Authentication failed".');
    }

    public function __toString(): string
    {
        return 'trackgfailing://';
    }
}

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    seedRoles();
    $this->template = EmailTemplate::query()->where('key', 'lead_alert_staff')->sole();
});

it('previews the copy with sample data, lists unknown placeholders, and saves an edit (content_editor)', function (): void {
    $editor = staff('content_editor');
    $this->actingAs($editor);

    $preview = EmailTemplateResource::preview('Hi {{ lead.name }}', '**{{ lead.reference }}** {{ nope }}');
    expect($preview->toHtml())->toContain('Hi Sample Customer')
        ->toContain('<strong>SS-L-2026-00001</strong>')
        ->toContain('Unknown placeholder {{ nope }}');

    Livewire::test(EditEmailTemplate::class, ['record' => $this->template->getRouteKey()])
        ->assertSee('Rendered with sample data')
        ->fillForm(['subject.en' => 'Alert {{ lead.reference }}', 'body.en' => 'New: {{ lead.name }}'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->template->refresh();
    expect($this->template->getTranslation('subject', 'en'))->toBe('Alert {{ lead.reference }}')
        ->and($this->template->updated_by)->toBe($editor->id)
        ->and($this->template->is_active)->toBeTrue();
});

it('a content_editor cannot switch a template off; an admin can', function (): void {
    $this->actingAs(staff('content_editor'));
    Livewire::test(EditEmailTemplate::class, ['record' => $this->template->getRouteKey()])
        ->fillForm(['is_active' => false])->call('save');
    expect($this->template->fresh()->is_active)->toBeTrue();

    $this->actingAs(staff('admin'));
    Livewire::test(EditEmailTemplate::class, ['record' => $this->template->getRouteKey()])
        ->fillForm(['is_active' => false])->call('save')->assertHasNoFormErrors();
    expect($this->template->fresh()->is_active)->toBeFalse();
});

it('inserts a variable into the body', function (): void {
    $this->actingAs(staff('admin'));
    $index = collect($this->template->variables)->search(fn (array $v) => $v['name'] === 'lead.city');

    $page = Livewire::test(EditEmailTemplate::class, ['record' => $this->template->getRouteKey()])
        ->fillForm(['body.en' => 'Where:'])
        ->callAction(TestAction::make('insert_'.$index)->schemaComponent('variables'));

    expect($page->get('data.body.en'))->toBe('Where: {{ lead.city }}');
});

it('"Send test to me" sends the unsaved copy with sample data, and shows the exact transport error', function (): void {
    $admin = staff('admin');
    $this->actingAs($admin);
    config(['mail.default' => 'array']);

    Livewire::test(EditEmailTemplate::class, ['record' => $this->template->getRouteKey()])
        ->fillForm(['subject.en' => 'Draft subject {{ lead.reference }}'])
        ->callAction('sendTest', ['to' => 'me@example.com'])
        ->assertNotified('Test email sent to me@example.com');

    $sent = app('mailer')->getSymfonyTransport()->messages();
    expect($sent)->toHaveCount(1)
        ->and($sent[0]->getOriginalMessage()->getSubject())->toBe('[Test] Draft subject SS-L-2026-00001')
        ->and($this->template->fresh()->getTranslation('subject', 'en'))->not->toContain('Draft subject'); // not saved

    Mail::extend('trackgfailing', fn () => new TrackGFailingTransport);
    config(['mail.mailers.trackgfailing' => ['transport' => 'trackgfailing']]);
    $settings = app(MailSettings::class);
    $settings->use_admin_settings = true;
    $settings->mailer = 'trackgfailing';
    $settings->save();

    Livewire::test(EditEmailTemplate::class, ['record' => $this->template->getRouteKey()])
        ->callAction('sendTest', ['to' => 'me@example.com'])
        ->assertNotified('The test email failed');

    expect(EmailLog::query()->where('template_key', 'lead_alert_staff')->latest('id')->first()->error)->toContain('535 Authentication failed');
});

it('templates cannot be created or deleted from the UI', function (): void {
    $admin = staff('admin');

    expect($admin->can('create', EmailTemplate::class))->toBeFalse()
        ->and($admin->can('delete', $this->template))->toBeFalse()
        ->and($admin->can('update', $this->template))->toBeTrue();
    $this->actingAs($admin)->get('/admin/settings/email-templates/create')->assertNotFound();
});

it('admins create a notification rule from the rules page (Commercial → user)', function (): void {
    $admin = staff('admin');
    $bilal = staff('sales');
    $this->actingAs($admin);

    Livewire::test(ManageNotificationRules::class)
        ->callAction('create', [
            'name' => 'Commercial → Bilal',
            'event' => 'lead.created',
            'sort' => 10,
            'is_active' => true,
            'conditions' => ['project_type' => ['Commercial Construction']],
            'actions' => ['assign_to_user_id' => $bilal->id, 'notify_users' => [$bilal->id], 'channels' => ['mail', 'database']],
        ])
        ->assertHasNoActionErrors();

    $rule = NotificationRule::query()->where('name', 'Commercial → Bilal')->sole();
    expect($rule->conditions['project_type'])->toBe(['Commercial Construction'])
        ->and((int) $rule->actions['assign_to_user_id'])->toBe($bilal->id)
        ->and($rule->actions['channels'])->toBe(['mail', 'database']);

    $this->actingAs(staff('sales'))->get('/admin/settings/notification-rules')->assertForbidden();
});

it('renders the template list, the editor and the rules page', function (): void {
    $this->actingAs(staff('admin'));

    $this->get('/admin/settings/email-templates')->assertOk()->assertSee('New lead alert (staff)');
    $this->get("/admin/settings/email-templates/{$this->template->id}/edit")->assertOk()
        ->assertSee('Send test to me')->assertSee('{{ lead.city }}')->assertSee('Rendered with sample data');
    $this->get('/admin/settings/notification-rules')->assertOk()->assertSee('All new leads');
});
