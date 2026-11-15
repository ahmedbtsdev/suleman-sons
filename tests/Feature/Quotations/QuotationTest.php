<?php

declare(strict_types=1);

use App\Actions\Quotations\CreateQuotationFromEstimate;
use App\Actions\Quotations\GenerateQuotationPdf;
use App\Actions\Quotations\QuotationWorkflow;
use App\Actions\Quotations\SendQuotation;
use App\Enums\LeadStatus;
use App\Enums\QuotationStatus;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Filament\Resources\Quotations\Pages\EditQuotation;
use App\Filament\Resources\Quotations\Pages\ViewQuotation;
use App\Models\EmailLog;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\NotificationRule;
use App\Models\Quotation;
use App\Notifications\RuleEventNotification;
use App\Services\Mail\MailBranding;
use App\Services\Quotations\QuotationTotals;
use App\Services\Spam\IpHasher;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Unit\Estimator\Support\DbFixture;

// M9 (7.10) quotations + checklist 27: create from the estimate, PDF, send → lead quoted; expiry; WhatsApp text.

/** A lead with a linked, priced public estimate (golden example A; rate version verified or not). */
function trackGQuotedLead(bool $verified = false, array $lead = []): array
{
    RateLimiter::clear('calc:'.IpHasher::hash('127.0.0.1'));
    DbFixture::seedConfig();
    DbFixture::version(['status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'is_verified' => $verified]);
    $token = test()->postJson('/api/v1/estimator/calculate', DbFixture::inputArray())->assertOk()->json('estimate_token');
    $estimate = Estimate::query()->where('token', $token)->sole();
    $model = Lead::factory()->create(array_merge(['email' => 'customer@example.com', 'latest_estimate_id' => $estimate->id], $lead));
    $estimate->forceFill(['lead_id' => $model->id])->save();

    return [$model, $estimate];
}

beforeEach(function (): void {
    Storage::fake('local');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    seedRoles();
    $this->admin = staff('admin');
});

it('creates a draft from the estimate with stage, add-on and contingency lines at the chosen basis', function (): void {
    [$lead, $estimate] = trackGQuotedLead();

    $mid = app(CreateQuotationFromEstimate::class)->handle($lead, $estimate, 'mid', $this->admin);
    $min = app(CreateQuotationFromEstimate::class)->handle($lead, $estimate, 'min', $this->admin);

    expect($mid->reference)->toMatch('/^SS-Q-\d{4}-\d{5}$/')
        ->and($mid->status)->toBe(QuotationStatus::Draft)
        ->and($mid->items->pluck('description')->all())->toBe(['Foundation', 'Red Structure', 'Grey Structure', 'Boundary wall & gate', 'Contingency (5 %)'])
        ->and($min->items->first()->amount_pkr)->toBe(500000)    // foundation min
        ->and($mid->items->first()->amount_pkr)->toBe(550000)    // (500,000 + 600,000) / 2
        ->and($min->subtotal_pkr)->toBe(5480000 + 274000)       // stages + add-on + contingency (7.11 A)
        ->and($min->total_pkr)->toBe(5754000)
        ->and($mid->valid_until->toDateString())->toBe(now()->addDays(15)->toDateString())
        ->and($mid->terms_text)->toStartWith('PLACEHOLDER')
        ->and($mid->internal_notes)->toBe(CreateQuotationFromEstimate::PLACEHOLDER_NOTE) // unverified rates
        ->and($mid->items->first()->construction_stage_id)->not->toBeNull();
});

it('prefills area lines at rate 0 from an unpriced estimate, and an empty draft without one', function (): void {
    [$lead, $estimate] = trackGQuotedLead();
    $estimate->forceFill(['priced' => false])->save();

    $q = app(CreateQuotationFromEstimate::class)->handle($lead, $estimate);
    expect($q->items->pluck('unit')->unique()->values()->all())->toContain('sq ft')
        ->and($q->items->sum('amount_pkr'))->toBe(0)
        ->and($q->internal_notes)->toBeNull();

    expect(app(CreateQuotationFromEstimate::class)->handle($lead)->items)->toHaveCount(0)
        // another lead's estimate is never used
        ->and(app(CreateQuotationFromEstimate::class)->handle(Lead::factory()->create(), $estimate)->estimate_id)->toBeNull();
});

it('computes amounts, discount and tax with exact decimals', function (): void {
    expect(QuotationTotals::amount('2150.50', '1800.25'))->toBe(3871438) // 3,871,437.6375 → half up
        ->and(QuotationTotals::compute(1000000, 100000, '16'))->toBe(['subtotal_pkr' => 1000000, 'discount_pkr' => 100000, 'tax_pkr' => 144000, 'total_pkr' => 1044000])
        ->and(QuotationTotals::compute(1000, 5000, '0')['total_pkr'])->toBe(0); // discount capped
});

it('renders the quotation PDF with the logo and DejaVu/Jost on the private disk', function (): void {
    [$lead, $estimate] = trackGQuotedLead();
    $q = app(CreateQuotationFromEstimate::class)->handle($lead, $estimate);

    $path = app(GenerateQuotationPdf::class)->handle($q);
    $data = app(GenerateQuotationPdf::class)->viewData($q);
    $html = view('pdf.quotation', $data + ['brand' => MailBranding::data(),
        'pdf' => ['logo' => MailBranding::logoDataUri(), 'jost' => null, 'reference' => $q->reference]])->render();

    Storage::disk('local')->assertExists($path);
    expect(Storage::disk('local')->get($path))->toStartWith('%PDF-')
        ->and($html)->toContain('data:image/png;base64,')
        ->toContain("'DejaVu Sans'")
        ->toContain($q->reference)
        ->toContain('PKR 5,50,000');
});

it('checklist 27: sends the quotation by email with the PDF (log mailer) and moves the lead new → contacted → quoted', function (): void {
    config(['mail.default' => 'array']);
    [$lead, $estimate] = trackGQuotedLead(lead: ['status' => 'new']);
    $q = app(CreateQuotationFromEstimate::class)->handle($lead, $estimate, 'mid', $this->admin);

    app(SendQuotation::class)->handle($q, $this->admin);

    $messages = app('mailer')->getSymfonyTransport()->messages();
    expect($messages)->toHaveCount(1);
    $email = $messages[0]->getOriginalMessage();
    expect($email->getSubject())->toBe("Quotation {$q->reference} from Suleman Sons")
        ->and($email->getTo()[0]->getAddress())->toBe('customer@example.com')
        ->and($email->getAttachments()[0]->getFilename())->toBe($q->reference.'.pdf')
        ->and($email->getHtmlBody())->toContain('Please find your quotation attached. It is valid until '.$q->valid_until->format('j M Y'));

    $lead->refresh();
    expect($q->fresh()->status)->toBe(QuotationStatus::Sent)
        ->and($q->fresh()->sent_at)->not->toBeNull()
        ->and($lead->status)->toBe(LeadStatus::Quoted)
        ->and($lead->quoted_at)->not->toBeNull()
        ->and($lead->statusHistory()->pluck('to_status')->map->value->all())->toBe(['contacted', 'quoted'])
        ->and(EmailLog::query()->where('template_key', 'quotation_customer')->sole()->status)->toBe('sent');
});

it('does not move a lead that is already past "quoted", and needs an email unless marked as sent', function (): void {
    [$lead, $estimate] = trackGQuotedLead(lead: ['status' => 'won', 'email' => null]);
    $q = app(CreateQuotationFromEstimate::class)->handle($lead, $estimate);

    expect(fn () => app(SendQuotation::class)->handle($q, $this->admin))->toThrow(ValidationException::class);

    app(SendQuotation::class)->handle($q, $this->admin, email: false);
    expect($q->fresh()->status)->toBe(QuotationStatus::Sent)->and($lead->fresh()->status)->toBe(LeadStatus::Won);
});

it('enforces send_quotation and the sales row scope through the lead', function (): void {
    $owner = staff('sales');
    $other = staff('sales');
    [$lead, $estimate] = trackGQuotedLead(lead: ['assigned_to' => $owner->id]);
    $q = app(CreateQuotationFromEstimate::class)->handle($lead, $estimate);

    expect($owner->can('view', $q))->toBeTrue()->and($owner->can('send', $q))->toBeTrue()
        ->and($other->can('view', $q))->toBeFalse()
        ->and(staff('viewer')->can('view', $q))->toBeTrue()
        ->and(staff('viewer')->can('send', $q))->toBeFalse()
        ->and(Quotation::query()->visibleTo($other)->count())->toBe(0)
        ->and(Quotation::query()->visibleTo($owner)->count())->toBe(1);

    expect(fn () => app(SendQuotation::class)->handle($q, $other))->toThrow(AuthorizationException::class);

    $url = route('quotations.pdf', ['quotation' => $q]);
    $this->actingAs($other)->get($url)->assertForbidden();
    $this->actingAs($owner)->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('only drafts are editable; accept fires quotation.accepted rules, reject records the outcome', function (): void {
    Notification::fake();
    NotificationRule::query()->create(['name' => 'Accepted → admins', 'event' => 'quotation.accepted', 'sort' => 1,
        'actions' => ['notify_roles' => ['admin'], 'channels' => ['database']]]);
    [$lead, $estimate] = trackGQuotedLead();
    $q = app(CreateQuotationFromEstimate::class)->handle($lead, $estimate);
    expect($this->admin->can('update', $q))->toBeTrue();

    app(SendQuotation::class)->handle($q, $this->admin, email: false);
    $q->refresh();
    expect($this->admin->can('update', $q))->toBeFalse()->and($this->admin->can('decide', $q))->toBeTrue();

    app(QuotationWorkflow::class)->accept($q, $this->admin);
    expect($q->fresh()->status)->toBe(QuotationStatus::Accepted)->and($q->fresh()->accepted_at)->not->toBeNull();
    Notification::assertSentTo($this->admin, RuleEventNotification::class, fn ($n) => $n->title === "Quotation {$q->reference} accepted");

    expect(fn () => app(QuotationWorkflow::class)->reject($q->fresh(), $this->admin))->toThrow(ValidationException::class);
});

it('quotations:expire expires sent quotations past their validity (drafts stay) and runs daily at 00:15', function (): void {
    $lead = Lead::factory()->create();
    $past = Quotation::factory()->create(['lead_id' => $lead->id, 'status' => 'sent', 'valid_until' => now()->subDay()->toDateString()]);
    $today = Quotation::factory()->create(['lead_id' => $lead->id, 'status' => 'sent', 'valid_until' => now()->toDateString()]);
    $draft = Quotation::factory()->create(['lead_id' => $lead->id, 'status' => 'draft', 'valid_until' => now()->subDays(5)->toDateString()]);

    $this->artisan('quotations:expire')->expectsOutput('Expired 1 quotation(s).')->assertSuccessful();

    expect($past->fresh()->status)->toBe(QuotationStatus::Expired)
        ->and($today->fresh()->status)->toBe(QuotationStatus::Sent)
        ->and($draft->fresh()->status)->toBe(QuotationStatus::Draft);

    $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->command, 'quotations:expire'));
    expect($event)->not->toBeNull()->and($event->expression)->toBe('15 0 * * *');
});

it('builds the WhatsApp copy text and wa.me link (never sent automatically)', function (): void {
    $lead = Lead::factory()->create(['name' => 'Sana', 'phone' => '0300 1112223', 'phone_e164' => '+923001112223', 'email' => null]);
    $q = Quotation::factory()->create(['lead_id' => $lead->id, 'reference' => 'SS-Q-2026-00042', 'total_pkr' => 5750000, 'valid_until' => '2026-12-01']);

    expect(QuotationWorkflow::whatsappText($q))
        ->toContain('Assalam-o-Alaikum Sana, your quotation SS-Q-2026-00042 from Suleman Sons Contractors & Builders is ready.')
        ->toContain('Total: PKR 57,50,000, valid until 1 Dec 2026.')
        ->and(QuotationWorkflow::whatsappUrl($q))->toStartWith('https://wa.me/923001112223?text=Assalam-o-Alaikum%20Sana');
});

it('admin UI: "Create quotation" on the lead, edit lines (totals recomputed), then "Send to customer"', function (): void {
    config(['mail.default' => 'array']);
    [$lead, $estimate] = trackGQuotedLead(lead: ['status' => 'contacted']);
    $this->actingAs($this->admin);

    Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])
        ->callAction('createQuotation', ['estimate_id' => $estimate->id, 'basis' => 'max'])
        ->assertHasNoActionErrors();
    $q = Quotation::query()->sole();
    expect($q->items)->toHaveCount(5);

    Livewire::test(EditQuotation::class, ['record' => $q->getRouteKey()])
        ->fillForm(['discount_pkr' => 100000, 'tax_pct' => 0])
        ->call('save')
        ->assertHasNoFormErrors();
    $q->refresh();
    expect($q->discount_pkr)->toBe(100000)->and($q->total_pkr)->toBe($q->subtotal_pkr - 100000);

    Livewire::test(ViewQuotation::class, ['record' => $q->getRouteKey()])
        ->callAction('send', ['email' => true, 'rates_checked' => true])
        ->assertHasNoActionErrors();

    expect($q->fresh()->status)->toBe(QuotationStatus::Sent)
        ->and($lead->fresh()->status)->toBe(LeadStatus::Quoted)
        ->and(app('mailer')->getSymfonyTransport()->messages())->toHaveCount(1);
});

it('admin UI: sending a quotation prefilled from PLACEHOLDER rates requires the "checked every rate" box', function (): void {
    [$lead, $estimate] = trackGQuotedLead();
    $q = app(CreateQuotationFromEstimate::class)->handle($lead, $estimate);
    $this->actingAs($this->admin);

    Livewire::test(ViewQuotation::class, ['record' => $q->getRouteKey()])
        ->callAction('send', ['email' => false, 'rates_checked' => false])
        ->assertHasActionErrors(['rates_checked']);

    expect($q->fresh()->status)->toBe(QuotationStatus::Draft);
});

it('renders the quotation, lead and estimate admin pages with the new actions', function (): void {
    [$lead, $estimate] = trackGQuotedLead();
    $q = app(CreateQuotationFromEstimate::class)->handle($lead, $estimate);
    $this->actingAs($this->admin);

    $this->get('/admin/quotations')->assertOk()->assertSee($q->reference);
    $this->get("/admin/quotations/{$q->id}")->assertOk()->assertSee('Send to customer')->assertSee('WhatsApp text');
    $this->get("/admin/quotations/{$q->id}/edit")->assertOk()->assertSee('Add line');
    $this->get("/admin/leads/{$lead->id}")->assertOk()->assertSee('Create quotation');
    $this->get("/admin/estimates/{$estimate->id}")->assertOk()->assertSee('Create quotation');

    $viewer = staff('viewer');
    $this->actingAs($viewer)->get("/admin/quotations/{$q->id}")->assertOk()->assertDontSee('Send to customer');
    $this->actingAs($viewer)->get("/admin/quotations/{$q->id}/edit")->assertForbidden();
});
