<?php

declare(strict_types=1);

use App\Actions\Estimates\GenerateEstimatePdf;
use App\Actions\Estimates\SendEstimateToCustomer;
use App\Models\EmailLog;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\RateVersion;
use App\Notifications\EstimateCustomerNotification;
use App\Services\Estimates\EstimatePresenter;
use App\Services\Mail\MailBranding;
use App\Services\Mail\TemplateVariables;
use App\Services\Spam\IpHasher;
use App\Settings\EstimatorSettings;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\Unit\Estimator\Support\DbFixture;

// M9 (7.10): estimate PDF, "Email me a copy", price visibility (7.9, rule 0.1.4).

function trackGShowPrices(bool $on): void
{
    $settings = app(EstimatorSettings::class);
    $settings->show_prices = $on;
    $settings->save();
}

/** A public estimate from the real calculate endpoint (golden example A rates). */
function trackGEstimate(bool $verified): Estimate
{
    RateLimiter::clear('calc:'.IpHasher::hash('127.0.0.1'));
    $version = RateVersion::query()->where('code', 'RV-TEST')->first();
    if ($version === null) {
        DbFixture::seedConfig();
        DbFixture::version(['status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'is_verified' => $verified]);
    } else {
        $version->forceFill(['is_verified' => $verified])->save();
    }
    $token = test()->postJson('/api/v1/estimator/calculate', DbFixture::inputArray())->assertOk()->json('estimate_token');

    return Estimate::query()->where('token', $token)->sole();
}

function trackGEnquiry(array $overrides = []): array
{
    return array_merge([
        'name' => 'Sana Iqbal', 'phone' => '0301 1112223', 'email' => 'sana@example.com', 'location' => 'Gujranwala',
        'projectType' => 'Grey Structure', 'plotSize' => '5 Marla', 'form_elapsed_ms' => '9000', 'source' => 'estimator',
    ], $overrides);
}

beforeEach(function (): void {
    Storage::fake('local');
    seedRoles();
    $this->admin = staff('admin');
});

it('hides every money figure in the PDF while the rates are unverified, even with "Show prices" on', function (): void {
    trackGShowPrices(true);
    $estimate = trackGEstimate(verified: false);

    $data = app(GenerateEstimatePdf::class)->viewData($estimate);
    $html = view('pdf.estimate', $data + ['brand' => MailBranding::data(), 'pdf' => ['logo' => null, 'jost' => null, 'reference' => $estimate->reference]])->render();

    expect($estimate->priced)->toBeTrue()
        ->and($data['showPrices'])->toBeFalse()
        ->and($data['money'])->toBe([])
        ->and($html)->not->toContain('PKR')
        ->toContain(EstimatePresenter::NO_PRICE_LINE)
        ->toContain('2,150 sq ft') // area figures stay
        ->toContain('preliminary estimate');
});

it('hides money when verified but "Show prices" is off, and shows the ranges when both are on', function (): void {
    trackGShowPrices(false);
    $estimate = trackGEstimate(verified: true);
    expect(EstimatePresenter::showsPrices($estimate))->toBeFalse(); // prices_visible was false at calculation time

    trackGShowPrices(true);
    $shown = trackGEstimate(verified: true);
    $data = app(GenerateEstimatePdf::class)->viewData($shown);

    expect($data['showPrices'])->toBeTrue()
        ->and($data['money']['Estimated total'])->toBe('PKR 57,50,000 – 69,00,000')
        ->and($data['money']['Cost per covered sq ft'])->toBe('PKR 2,670 – 3,210');

    // Turning "Show prices" off later hides them again in a new PDF.
    trackGShowPrices(false);
    expect(app(GenerateEstimatePdf::class)->viewData($shown)['showPrices'])->toBeFalse();
});

it('renders the estimate PDF with dompdf and stores it on the private disk', function (): void {
    $estimate = trackGEstimate(verified: false);

    $path = app(GenerateEstimatePdf::class)->handle($estimate, 'Sana Iqbal');

    expect($path)->toBe('estimates/'.now()->format('Y').'/'.$estimate->reference.'.pdf')
        ->and($estimate->fresh()->pdf_path)->toBe($path);
    Storage::disk('local')->assertExists($path);
    expect(Storage::disk('local')->get($path))->toStartWith('%PDF-');
    Storage::disk('public')->assertMissing($path);
});

it('queues the estimate email only when the customer ticked "Email me a copy" and gave an email', function (): void {
    Queue::fake();
    $estimate = trackGEstimate(verified: false);

    $this->post('/api/v1/enquiries', trackGEnquiry(['estimate_token' => $estimate->token]))->assertStatus(201);
    Queue::assertNotPushed(SendEstimateToCustomer::class);

    $other = trackGEstimate(verified: false);
    $this->post('/api/v1/enquiries', trackGEnquiry(['phone' => '0333 4445556', 'email' => 'b@example.com', 'estimate_token' => $other->token, 'email_estimate_copy' => '1']))
        ->assertStatus(201);
    Queue::assertPushed(SendEstimateToCustomer::class, fn (SendEstimateToCustomer $job) => $job->estimate->is($other) && $job->email === 'b@example.com');

    $settings = app(EstimatorSettings::class);
    $settings->email_pdf_enabled = false;
    $settings->save();
    $third = trackGEstimate(verified: false);
    $this->post('/api/v1/enquiries', trackGEnquiry(['phone' => '0344 5556667', 'email' => 'c@example.com', 'estimate_token' => $third->token, 'email_estimate_copy' => '1']))
        ->assertStatus(201);
    Queue::assertPushed(SendEstimateToCustomer::class, 1);
});

it('emails the PDF with the estimate_customer template, no range while hidden, and records it', function (): void {
    Notification::fake();
    $estimate = trackGEstimate(verified: false);
    $lead = Lead::factory()->create(['email' => 'sana@example.com']);
    $estimate->forceFill(['lead_id' => $lead->id])->save();

    (new SendEstimateToCustomer($estimate, 'sana@example.com', 'Sana Iqbal'))->handle(app(GenerateEstimatePdf::class));

    Notification::assertSentOnDemand(EstimateCustomerNotification::class, function (EstimateCustomerNotification $n, $channels, $notifiable) use ($estimate): bool {
        $mail = $n->toMail($notifiable);
        $html = (string) $mail->render();

        return $notifiable->routes['mail'] === 'sana@example.com'
            && $mail->subject === "Your Suleman Sons estimate summary ({$estimate->reference})"
            && str_contains($html, 'Attached is a summary of the details you entered in our estimator.')
            && ! str_contains($html, 'PKR')
            && count($mail->rawAttachments) === 1
            && $mail->rawAttachments[0]['name'] === $estimate->reference.'.pdf';
    });

    expect($estimate->fresh()->emailed_at)->not->toBeNull()
        ->and(EmailLog::query()->where('template_key', 'estimate_customer')->sole()->status)->toBe('sent')
        ->and($lead->notes()->where('body', 'like', "Estimate {$estimate->reference} emailed%")->exists())->toBeTrue();
});

it('includes the range in the email only when prices may be shown', function (): void {
    trackGShowPrices(true);
    $estimate = trackGEstimate(verified: true);

    $vars = TemplateVariables::customerEstimate($estimate);
    expect($vars['range'])->toBe('PKR 57,50,000 – 69,00,000')
        ->and($vars['summary'])->toContain('2,150 sq ft covered')->not->toContain('PKR');
});

it('lets staff download the estimate PDF only with access to the estimate and its lead', function (): void {
    $estimate = trackGEstimate(verified: false);
    $owner = staff('sales');
    $lead = Lead::factory()->create(['assigned_to' => $owner->id]);
    $estimate->forceFill(['lead_id' => $lead->id])->save();
    $url = route('estimates.pdf', ['estimate' => $estimate]);

    $this->get($url)->assertRedirect();
    $this->actingAs(staff('content_editor'))->get($url)->assertForbidden();
    $this->actingAs(staff('sales'))->get($url)->assertForbidden(); // another sales user's lead
    $this->actingAs($owner)->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($this->admin)->get($url)->assertOk();
});
