<?php

declare(strict_types=1);

use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Notifications\Leads\LeadAcknowledgementNotification;
use App\Notifications\Leads\NewLeadNotification;
use App\Services\Mail\EmailTemplateDefaults;
use App\Services\Mail\TemplateRenderer;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Support\Facades\Notification;

// Test 47 (16.2) + M10 acceptance "editing the staff alert subject changes the next alert" (checklist 29).

function tplRenderer(): TemplateRenderer
{
    return app(TemplateRenderer::class);
}

it('47: replaces placeholders, HTML-escapes them and never executes Blade in DB content', function (): void {
    $body = "Hello {{ customer.name }}\n\n@php echo 'pwned'; @endphp\n\n{!! \$secret !!} and {{ 7*7 }} and {{customer.name}}";

    $out = tplRenderer()->renderString('Hi {{ customer.name }}', $body, ['customer' => ['name' => '<script>alert(1)</script> & Co']]);

    expect($out->html)->toContain('Hello &lt;script&gt;alert(1)&lt;/script&gt; &amp; Co')
        ->not->toContain('<script>')
        ->toContain('@php echo')       // inert text, not executed
        ->not->toContain('pwned</')    // nothing evaluated
        ->toContain('{!! $secret !!}') // stays literal
        ->not->toContain('49')
        ->and($out->subject)->toBe('Hi <script>alert(1)</script> & Co') // plain-text subject
        ->and($out->warnings)->toBe(['Unknown placeholder {{ 7*7 }} (rendered empty).']);
});

it('47b: a value can never inject Markdown, HTML or an unsafe link', function (): void {
    $out = tplRenderer()->renderString('s', "Name: {{ n }}\n\n[Open]({{ url }}) [Safe]({{ ok }})", [
        'n' => '**bold** <b>x</b> [link](https://evil.example)',
        'url' => 'javascript:alert(1)',
        'ok' => 'https://example.com/a?b=1&c=2',
    ]);

    expect($out->html)->toContain('**bold** &lt;b&gt;x&lt;/b&gt; [link](https://evil.example)')
        ->not->toContain('<strong>bold')
        ->toContain('<a href="#">Open</a>')
        ->toContain('href="https://example.com/a?b=1&amp;c=2"');
});

it('47c: renders unknown and nested placeholders empty with a warning, and keeps line breaks', function (): void {
    $out = tplRenderer()->renderString('{{ a.b }} {{ missing }}', "Line 1 {{ a.b }}\nLine 2 {{ a }}", ['a' => ['b' => 'B']]);

    expect($out->subject)->toBe('B')
        ->and($out->html)->toContain('Line 1 B<br>')
        ->and($out->warnings)->toContain('Unknown placeholder {{ missing }} (rendered empty).')
        ->toContain('Unknown placeholder {{ a }} (rendered empty).');
});

it('seeds every Appendix C template once (create-only) and falls back to the default copy when a row is missing', function (): void {
    expect(EmailTemplate::query()->count())->toBe(count(EmailTemplateDefaults::all()));

    $alert = EmailTemplate::query()->where('key', 'lead_alert_staff')->sole();
    $alert->setTranslation('subject', 'en', 'Edited')->save();
    (new EmailTemplateSeeder)->run();
    expect($alert->fresh()->getTranslation('subject', 'en'))->toBe('Edited')
        ->and(EmailTemplate::query()->count())->toBe(count(EmailTemplateDefaults::all()));

    EmailTemplate::query()->where('key', 'lead_ack_customer')->delete();
    $out = tplRenderer()->render('lead_ack_customer', ['lead' => ['reference' => 'SS-L-2026-00009']]);
    expect($out->subject)->toBe('We have received your enquiry (SS-L-2026-00009)');

    tplRenderer()->render('no_such_template', []);
})->throws(InvalidArgumentException::class);

it('M10: editing the staff alert subject changes the next alert, and the body is the edited copy', function (): void {
    Notification::fake();
    seedRoles();
    $admin = staff('admin');

    $template = EmailTemplate::query()->where('key', 'lead_alert_staff')->sole();
    $template->setTranslation('subject', 'en', 'Lead {{ lead.reference }} for {{ lead.city }}')
        ->setTranslation('body', 'en', "Call **{{ lead.name }}** now.\n\n[Open lead]({{ lead.url }})")
        ->save();

    $this->post('/api/v1/enquiries', [
        'name' => 'Ahmed Khan', 'phone' => '0300 1234567', 'location' => 'Gujranwala', 'projectType' => 'New House',
        'plotSize' => '5 Marla', 'form_elapsed_ms' => '9000',
    ])->assertStatus(201);
    $lead = Lead::query()->sole();

    Notification::assertSentTo($admin, NewLeadNotification::class, function (NewLeadNotification $n) use ($admin, $lead): bool {
        $mail = $n->toMail($admin);
        $html = (string) $mail->render();

        return $mail->subject === "Lead {$lead->reference} for Gujranwala"
            && str_contains($html, 'Call <strong>Ahmed Khan</strong> now.')
            && str_contains($html, '/leads/'.$lead->id);
    });
});

it('stops a customer email while its template is inactive (staff mails still go out)', function (): void {
    Notification::fake();
    seedRoles();
    $admin = staff('admin');
    EmailTemplate::query()->where('key', 'lead_ack_customer')->update(['is_active' => false]);
    EmailTemplate::query()->where('key', 'lead_alert_staff')->update(['is_active' => false]);

    $this->post('/api/v1/enquiries', [
        'name' => 'Ahmed Khan', 'phone' => '0300 1234567', 'email' => 'a@example.com', 'location' => 'Gujranwala',
        'projectType' => 'New House', 'plotSize' => '5 Marla', 'form_elapsed_ms' => '9000',
    ])->assertStatus(201);

    Notification::assertSentOnDemandTimes(LeadAcknowledgementNotification::class, 0);
    Notification::assertSentTo($admin, NewLeadNotification::class);
});

it('wraps the rendered body in the branded layout with the company footer', function (): void {
    $mail = tplRenderer()->mail('lead_ack_customer', ['customer' => ['name' => 'Sana'], 'lead' => ['reference' => 'R-1', 'project_type' => 'New House']]);
    $html = (string) $mail->render();

    expect($html)->toContain('Assalam-o-Alaikum Sana,')
        ->toContain('<strong>Your reference:</strong> R-1')
        ->toContain('Suleman Sons Contractors &amp; Builders')
        ->toContain('#0E3B2E');
});
