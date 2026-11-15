<?php

declare(strict_types=1);

use App\Enums\LeadStatus;
use App\Exceptions\Leads\PhoneRateLimited;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\LeadSubmission;
use App\Models\TrackingEvent;
use App\Notifications\Leads\LeadAcknowledgementNotification;
use App\Notifications\Leads\NewLeadNotification;
use App\Notifications\Leads\RepeatSubmissionNotification;
use App\Settings\LeadSettings;
use Database\Seeders\LeadsEstimatorPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\Unit\Estimator\Support\DbFixture;

// Tests 25–32 and 35 (16.2, forms and leads).

const ENQUIRY_MESSAGE = 'Thank you. Your enquiry has reached Suleman Sons. Our team will review your project details and contact you to arrange a consultation.';

function enquiry(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ahmed Khan',
        'phone' => '0300 1234567',
        'email' => 'Ahmed@Example.com',
        'location' => 'Model Town, Gujranwala',
        'projectType' => 'Grey Structure',
        'plotSize' => '5 Marla',
        'floors' => 'Ground + First',
        'constructionType' => 'Grey structure',
        'budget' => '',
        'start' => 'Within a few months',
        'details' => 'Corner plot, need a double storey house.',
        'source' => 'enquiry_form',
        'utm' => json_encode(['utm_source' => 'google', 'utm_campaign' => 'launch']),
        'landing_page' => '/',
        'form_elapsed_ms' => '42000',
        'company_website' => '',
    ], $overrides);
}

beforeEach(function (): void {
    Notification::fake();
    seedRoles();
    (new LeadsEstimatorPermissionsSeeder)->run();
    $this->admin = staff('admin');
    $this->sales = staff('sales', ['accepts_leads' => true]);
    $this->salesOff = staff('sales', ['accepts_leads' => false]);
});

it('25: creates a lead and a submission, normalizes the phone, notifies staff and acknowledges the customer', function (): void {
    $response = $this->post('/api/v1/enquiries', enquiry())->assertStatus(201);

    expect($response->json())->toBe(['ok' => true, 'reference' => $response->json('reference'), 'message' => ENQUIRY_MESSAGE])
        ->and($response->json('reference'))->toMatch('/^SS-L-\d{4}-\d{5}$/');

    $lead = Lead::query()->sole();
    expect($lead->phone_e164)->toBe('+923001234567')
        ->and($lead->email)->toBe('ahmed@example.com')
        ->and($lead->reference)->toBe($response->json('reference'))
        ->and($lead->status)->toBe(LeadStatus::New)
        ->and($lead->source->value)->toBe('enquiry_form')
        ->and($lead->project_type)->toBe('Grey Structure')
        ->and($lead->utm_source)->toBe('google')
        ->and($lead->is_spam)->toBeFalse()
        ->and($lead->ip_hash)->toHaveLength(64);

    $submission = LeadSubmission::query()->sole();
    expect($submission->reference)->toBe($lead->reference)
        ->and($submission->payload['project_type'])->toBe('Grey Structure');

    Notification::assertSentTo([$this->admin, $this->sales], NewLeadNotification::class);
    Notification::assertNotSentTo($this->salesOff, NewLeadNotification::class);
    Notification::assertSentOnDemand(LeadAcknowledgementNotification::class,
        fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'ahmed@example.com' && $n->reference === $lead->reference);
});

it('25b: renders the staff alert and the customer acknowledgement with the Appendix C wording', function (): void {
    $this->post('/api/v1/enquiries', enquiry())->assertStatus(201);
    $lead = Lead::query()->sole();

    $alert = (new NewLeadNotification($lead, $lead->reference))->toMail($this->admin);
    // M10: both bodies come from the email_templates rows through TemplateRenderer (branded layout).
    expect($alert->subject)->toBe("New lead {$lead->reference}: Grey Structure, Model Town, Gujranwala (Enquiry form)")
        ->and((string) $alert->render())->toContain('Open lead')->toContain('<strong>Ahmed Khan</strong>');

    $ack = (new LeadAcknowledgementNotification('Ahmed Khan', $lead->reference, 'Grey Structure'))->toMail(new stdClass);
    expect($ack->subject)->toBe("We have received your enquiry ({$lead->reference})")
        ->and((string) $ack->render())->toContain('Assalam-o-Alaikum Ahmed Khan,')->toContain(ENQUIRY_MESSAGE);
});

it('26: rejects an invalid phone with the exact site message, and missing fields per field', function (): void {
    $this->post('/api/v1/enquiries', enquiry(['phone' => '12345']))
        ->assertStatus(422)
        ->assertJsonPath('errors.phone.0', 'Please enter a Pakistani mobile number, for example 03XX XXXXXXX.');

    $this->post('/api/v1/enquiries', enquiry(['email' => 'not-an-email']))
        ->assertStatus(422)
        ->assertJsonPath('errors.email.0', 'Please check this email address.');

    $response = $this->post('/api/v1/enquiries', ['form_elapsed_ms' => 9000])->assertStatus(422);
    foreach (['name', 'phone', 'location', 'projectType', 'plotSize'] as $field) {
        expect($response->json("errors.{$field}.0"))->toBe('Please fill in this field.');
    }

    // The accepted phone formats (8.5).
    foreach (['+923001234567', '00923001234567', '0300-1234567'] as $i => $phone) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.($i + 1)])
            ->post('/api/v1/enquiries', enquiry(['phone' => $phone, 'email' => "p{$i}@example.com"]))->assertStatus(201);
    }
    expect(Lead::query()->pluck('phone_e164')->unique()->all())->toBe(['+923001234567'])
        ->and(Lead::query()->count())->toBe(1); // all three went to the same open lead
});

it('27: answers a honeypot hit with the same 201, stores it as spam and notifies nobody', function (): void {
    $real = $this->post('/api/v1/enquiries', enquiry(['phone' => '03007654321', 'email' => 'real@example.com']))->assertStatus(201)->json();
    Notification::fake();

    $bot = $this->post('/api/v1/enquiries', enquiry(['company_website' => 'http://spam.example']))->assertStatus(201)->json();

    expect(array_keys($bot))->toBe(array_keys($real))
        ->and($bot['message'])->toBe($real['message'])
        ->and($bot['ok'])->toBeTrue()
        ->and($bot['reference'])->toMatch('/^SS-L-\d{4}-\d{5}$/');

    $spam = Lead::query()->where('reference', $bot['reference'])->sole();
    expect($spam->status)->toBe(LeadStatus::Spam)->and($spam->is_spam)->toBeTrue()
        ->and($spam->submissions()->sole()->honeypot_tripped)->toBeTrue();

    Notification::assertNothingSent();
});

it('27b: treats form_elapsed_ms under 3 s as spam with the same 201, but a missing value is not spam on its own', function (): void {
    $fast = $this->post('/api/v1/enquiries', enquiry(['form_elapsed_ms' => '1200']))->assertStatus(201);
    expect($fast->json('message'))->toBe(ENQUIRY_MESSAGE);
    $lead = Lead::query()->where('reference', $fast->json('reference'))->sole();
    expect($lead->is_spam)->toBeTrue()->and($lead->submissions()->sole()->too_fast)->toBeTrue();
    Notification::assertNothingSent();

    $data = enquiry(['phone' => '03111111111', 'email' => 'other@example.com']);
    unset($data['form_elapsed_ms']);
    $ok = $this->post('/api/v1/enquiries', $data)->assertStatus(201);
    $lead2 = Lead::query()->where('reference', $ok->json('reference'))->sole();
    expect($lead2->is_spam)->toBeFalse()->and($lead2->spam_score)->toBe(2);
    Notification::assertSentTo($this->admin, NewLeadNotification::class);
});

it('28: attaches a repeat submission to the open lead with a new reference and notifies the assignee', function (): void {
    $first = $this->post('/api/v1/enquiries', enquiry())->assertStatus(201)->json('reference');
    $lead = Lead::query()->sole();
    $lead->update(['assigned_to' => $this->sales->id, 'plot_size_text' => '5 Marla (staff edit)']);
    Notification::fake();

    $second = $this->post('/api/v1/enquiries', enquiry(['source' => 'estimator', 'plotSize' => '7 Marla', 'budget' => '60 lakh']))
        ->assertStatus(201)->assertJson(['ok' => true, 'message' => ENQUIRY_MESSAGE])->json('reference');

    $lead->refresh();
    expect(Lead::query()->count())->toBe(1)
        ->and($lead->submissions_count)->toBe(2)
        ->and($second)->not->toBe($first)->not->toBe($lead->reference)
        ->and($lead->plot_size_text)->toBe('5 Marla (staff edit)') // never overwrite staff edits
        ->and($lead->budget_text)->toBe('60 lakh') // empty fields are filled
        ->and($lead->notes()->where('body', 'like', 'Repeat enquiry via Estimator%')->exists())->toBeTrue()
        ->and(LeadSubmission::query()->where('reference', $second)->value('lead_id'))->toBe($lead->id);

    Notification::assertSentTo($this->sales, RepeatSubmissionNotification::class);
    Notification::assertNotSentTo($this->admin, NewLeadNotification::class);
});

it('28b: a closed lead with the same phone yields a new lead marked as returning customer', function (): void {
    $old = Lead::factory()->create(['phone' => '0300 1234567', 'phone_e164' => '+923001234567', 'status' => 'won']);

    $ref = $this->post('/api/v1/enquiries', enquiry())->assertStatus(201)->json('reference');

    $new = Lead::query()->where('reference', $ref)->sole();
    expect($new->id)->not->toBe($old->id)
        ->and($new->previous_lead_id)->toBe($old->id)
        ->and($new->isReturningCustomer())->toBeTrue();
});

it('29: links the estimate of the given estimate_token', function (): void {
    DbFixture::seedConfig();
    DbFixture::version(['status' => 'active', 'effective_from' => now()->subDay()->toDateString()]);
    $token = $this->postJson('/api/v1/estimator/calculate', DbFixture::inputArray())->assertOk()->json('estimate_token');

    $this->post('/api/v1/enquiries', enquiry(['source' => 'estimator', 'estimate_token' => $token]))->assertStatus(201);

    $lead = Lead::query()->sole();
    $estimate = Estimate::query()->where('token', $token)->sole();
    expect($lead->latest_estimate_id)->toBe($estimate->id)
        ->and($estimate->lead_id)->toBe($lead->id)
        ->and($lead->submissions()->sole()->estimate_id)->toBe($estimate->id)
        ->and($lead->notes()->where('body', 'like', 'Estimate '.$estimate->reference.'%')->exists())->toBeTrue();
});

it('30: stores a PDF on the private disk, rejects exe, svg and > 10 MB, and guards the download', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $pdf = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n";
    $this->post('/api/v1/enquiries', enquiry(['drawing' => UploadedFile::fake()->createWithContent('plot plan.pdf', $pdf)]))
        ->assertStatus(201);
    $lead = Lead::query()->sole();
    $media = $lead->getFirstMedia(Lead::DRAWINGS);
    expect($media)->not->toBeNull()->and($media->disk)->toBe('local')->and($media->file_name)->not->toContain('plot plan');
    Storage::disk('local')->assertExists($media->getPathRelativeToRoot());
    Storage::disk('public')->assertMissing($media->getPathRelativeToRoot());

    foreach ([
        UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
        UploadedFile::fake()->create('drawing.svg', 10, 'image/svg+xml'),
        UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf'),
    ] as $i => $file) {
        $this->post('/api/v1/enquiries', enquiry(['phone' => '0321000000'.$i, 'email' => "f{$i}@example.com", 'drawing' => $file]))
            ->assertStatus(422)->assertJsonValidationErrors(['drawing']);
    }

    $url = route('leads.attachments.download', ['lead' => $lead->id, 'media' => $media->id]);
    $this->get($url)->assertRedirect(); // guest → login

    $other = staff('sales');
    $lead->update(['assigned_to' => $other->id]);
    $this->actingAs($this->sales)->get($url)->assertForbidden(); // another user's lead
    $this->actingAs(staff('content_editor'))->get($url)->assertForbidden(); // no lead access at all
    $this->actingAs($this->admin)->get($url)->assertOk()->assertHeader('content-disposition');

    expect(Activity::query()->where('log_name', 'export')->where('event', 'attachment_downloaded')->count())->toBe(1);
});

it('31: rate-limits the 6th enquiry in a minute per IP and the 4th per phone per hour', function (): void {
    for ($i = 1; $i <= 3; $i++) {
        $this->post('/api/v1/enquiries', enquiry())->assertStatus(201);
    }
    $this->post('/api/v1/enquiries', enquiry())
        ->assertStatus(429)
        ->assertJson(['message' => PhoneRateLimited::MESSAGE]);

    $this->post('/api/v1/enquiries', enquiry(['phone' => '03334445556']))->assertStatus(201); // 5th request from the IP
    $this->post('/api/v1/enquiries', enquiry(['phone' => '03334445557']))
        ->assertStatus(429)->assertJson(['message' => 'Too many requests']);
});

it('32: accepts the lead as captcha_unverified when the captcha provider is down', function (): void {
    $settings = app(LeadSettings::class);
    $settings->captcha_provider = 'turnstile';
    $settings->turnstile_secret = 'secret';
    $settings->save();
    Http::fake(['challenges.cloudflare.com/*' => Http::response('upstream error', 502)]);

    $this->post('/api/v1/enquiries', enquiry(['cf-turnstile-response' => 'token']))->assertStatus(201);

    $lead = Lead::query()->sole();
    expect($lead->captcha_unverified)->toBeTrue()->and($lead->is_spam)->toBeFalse();
    Notification::assertSentTo($this->admin, NewLeadNotification::class);
});

it('32b: treats a captcha the provider rejects as spam, with the same 201', function (): void {
    $settings = app(LeadSettings::class);
    $settings->captcha_provider = 'turnstile';
    $settings->turnstile_secret = 'secret';
    $settings->save();
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);

    $ref = $this->post('/api/v1/enquiries', enquiry(['cf-turnstile-response' => 'bad']))
        ->assertStatus(201)->assertJson(['message' => ENQUIRY_MESSAGE])->json('reference');

    $lead = Lead::query()->where('reference', $ref)->sole();
    expect($lead->is_spam)->toBeTrue()->and($lead->submissions()->sole()->captcha_passed)->toBeFalse();
    Notification::assertNothingSent();
});

it('35: creates a lead with source=callback from the callback endpoint', function (): void {
    $response = $this->postJson('/api/v1/callbacks', [
        'name' => 'Bilal', 'phone' => '0345 1112223', 'preferred_time' => 'Evening (after 5 pm)', 'note' => 'Call about 10 marla',
        'utm' => ['utm_source' => 'facebook'], 'company_website' => '', 'form_elapsed_ms' => 6000,
    ])->assertStatus(201);

    expect($response->json())->toBe(['ok' => true, 'reference' => $response->json('reference')]);
    $lead = Lead::query()->sole();
    expect($lead->source->value)->toBe('callback')
        ->and($lead->phone_e164)->toBe('+923451112223')
        ->and($lead->preferred_contact_time)->toBe('Evening (after 5 pm)')
        ->and($lead->utm_source)->toBe('facebook')
        ->and($lead->submissions()->sole()->form)->toBe('callback');
    Notification::assertSentTo($this->admin, NewLeadNotification::class);

    $this->postJson('/api/v1/callbacks', ['name' => '', 'phone' => '999'])
        ->assertStatus(422)
        ->assertJsonPath('errors.name.0', 'Please fill in this field.')
        ->assertJsonPath('errors.phone.0', 'Please enter a Pakistani mobile number, for example 03XX XXXXXXX.');
});

it('records tracking beacons with 204 and drops unknown events silently', function (): void {
    $this->postJson('/api/v1/track', ['event' => 'whatsapp_click', 'target' => 'header', 'page' => '/', 'session_id' => 's_1', 'utm' => ['utm_source' => 'x']])
        ->assertNoContent();
    $this->call('POST', '/api/v1/track', [], [], [], ['CONTENT_TYPE' => 'text/plain'], json_encode(['event' => 'handoff_email']))
        ->assertNoContent();
    $this->postJson('/api/v1/track', ['event' => 'drop_table'])->assertNoContent();

    expect(TrackingEvent::query()->orderBy('id')->pluck('event')->all())->toBe(['whatsapp_click', 'handoff_email'])
        ->and(TrackingEvent::query()->first()->ip_hash)->toHaveLength(64);
});
