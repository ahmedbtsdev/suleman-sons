<?php

declare(strict_types=1);

use App\Actions\Reviews\RequestReview;
use App\Actions\Reviews\ReviewWorkflow;
use App\Cms\Api\SitePayload;
use App\Enums\ReviewSource;
use App\Enums\ReviewStatus;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Filament\Resources\Reviews\Pages\CreateReview;
use App\Filament\Resources\Reviews\Pages\EditReview;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\PageSection;
use App\Models\Review;
use App\Models\ReviewRequest;
use App\Notifications\Reviews\ReviewRequestNotification;
use App\Notifications\RuleEventNotification;
use App\Services\Content\ContentVersion;
use App\Services\Seo\JsonLdBuilder;
use Database\Seeders\EmailTemplateSeeder;
use Database\Seeders\NotificationRuleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

// Test 46 (16.2) + M12 acceptance: verified reviews only, review requests from won leads, approval
// workflow with separation of duties, section-mode fallback, API and JSON-LD only for publishable reviews.

beforeEach(function (): void {
    seedSite();
});

/** @param array<string, mixed> $attributes */
function makeReview(array $attributes = [], array $state = []): Review
{
    $review = new Review(array_merge([
        'customer_name' => 'Private Customer Name',
        'display_name' => 'Ahmed K.',
        'city' => 'Gujranwala',
        'body' => ['en' => 'Real words written by a real customer for this test.'],
        'source' => ReviewSource::Google,
        'source_url' => 'https://maps.google.com/review/abc',
        'consent_given' => true,
        'consent_at' => now(),
        'consent_method' => 'public_platform',
    ], $attributes));
    $review->forceFill(array_merge(['status' => ReviewStatus::Pending], $state))->save();

    return $review;
}

function setReviewsMode(string $mode): void
{
    $section = PageSection::query()->where('anchor_id', 'customer-reviews')->firstOrFail();
    $content = $section->content;
    $content['en']['mode'] = $mode;
    $section->content = $content;
    $section->save();
    ContentVersion::bump();
}

function reviewsSectionHtml(string $html): string
{
    preg_match('#<section id="customer-reviews".*?</section>#s', $html, $m);

    return $m[0] ?? '';
}

it('46: reviews that are pending, unconsented or unverified never appear in the API; the verifier is not the approver', function (): void {
    $approved = ['status' => ReviewStatus::Approved, 'approved_at' => now(), 'verified_at' => now()];
    makeReview(['display_name' => 'Pending P.']);
    makeReview(['display_name' => 'Unconsented U.', 'consent_given' => false], $approved);
    makeReview(['display_name' => 'Unverified V.'], ['status' => ReviewStatus::Approved, 'approved_at' => now()]);
    makeReview(['display_name' => 'No Evidence E.', 'source_url' => null], $approved);
    makeReview(['display_name' => 'Rejected R.'], ['status' => ReviewStatus::Rejected, 'verified_at' => now()]);
    makeReview(['display_name' => 'Hidden H.'], ['status' => ReviewStatus::Hidden, 'verified_at' => now(), 'approved_at' => now()]);
    $good = makeReview(['display_name' => 'Published P.'], $approved);
    ContentVersion::bump();

    $json = $this->getJson('/api/v1/reviews')->assertOk()->json('data');
    expect($json)->toHaveCount(1)
        ->and($json[0]['display_name'])->toBe('Published P.')
        ->and($json[0]['body'])->toBe('Real words written by a real customer for this test.')
        ->and(json_encode($json))->not->toContain('Private Customer Name')->not->toContain('submitted_ip_hash')->not->toContain('lead_id')
        ->and(Review::query()->publishable()->pluck('id')->all())->toBe([$good->id]);

    // Separation of duties: the verifier may not approve (unless super_admin); content_editor cannot approve at all.
    $manual = makeReview(['display_name' => 'Manual M.']);
    $verifier = staff('admin');
    $approver = staff('admin');
    ReviewWorkflow::verify($manual, $verifier);
    expect(fn () => ReviewWorkflow::approve($manual->fresh(), $verifier))->toThrow(AuthorizationException::class)
        ->and(fn () => ReviewWorkflow::approve($manual->fresh(), staff('content_editor')))->toThrow(AuthorizationException::class)
        ->and(fn () => ReviewWorkflow::verify(makeReview(), staff('sales')))->toThrow(AuthorizationException::class);
    ReviewWorkflow::approve($manual->fresh(), $approver);
    expect($manual->fresh()->isPublishable())->toBeTrue()->and($manual->fresh()->approved_by)->toBe($approver->id);

    $super = staff('super_admin');
    $own = makeReview(['display_name' => 'Super S.']);
    ReviewWorkflow::verify($own, $super);
    ReviewWorkflow::approve($own->fresh(), $super);
    expect($own->fresh()->status)->toBe(ReviewStatus::Approved);

    // A manual review without a lead must be verified before approval; no evidence cannot be verified; no consent cannot be approved.
    expect(fn () => ReviewWorkflow::approve(makeReview(), $approver))->toThrow(ValidationException::class)
        ->and(fn () => ReviewWorkflow::verify(makeReview(['source_url' => null]), $verifier))->toThrow(ValidationException::class)
        ->and(fn () => ReviewWorkflow::approve(makeReview(['consent_given' => false]), $approver))->toThrow(ValidationException::class);
});

it('M12: a review submitted from a won lead\'s link appears only after approval', function (): void {
    Notification::fake();
    (new EmailTemplateSeeder)->run();
    (new NotificationRuleSeeder)->run();
    $sales = staff('sales');
    $admin = staff('admin');
    $lead = Lead::factory()->status('won')->create(['name' => 'Bilal Ahmed', 'email' => 'customer@example.test', 'phone_e164' => '+923001234567']);
    $homeBefore = $this->get('/')->assertOk()->getContent();

    // Only a won lead can get a request.
    expect(fn () => app(RequestReview::class)->handle(Lead::factory()->status('quoted')->create(), $sales))->toThrow(ValidationException::class);

    $result = app(RequestReview::class)->handle($lead, $sales, RequestReview::VIA_EMAIL);
    $token = (string) str($result['url'])->afterLast('/review/');
    $request = $result['request']->fresh();
    expect($request->token_hash)->toBe(hash('sha256', $token))->not->toBe($token)
        ->and($request->expires_at->between(now()->addDays(29), now()->addDays(31)))->toBeTrue()
        ->and($request->sent_by)->toBe($sales->id)
        ->and($lead->notes()->count())->toBeGreaterThan(0);
    Notification::assertSentTo(new AnonymousNotifiable, ReviewRequestNotification::class, function (ReviewRequestNotification $n, array $channels, AnonymousNotifiable $notifiable) use ($result): bool {
        $mail = $n->toMail($notifiable);

        // Rendered by TemplateRenderer from the seeded review_request_customer template (escaped name, real link).
        $html = (string) $mail->render();

        return $notifiable->routes['mail'] === 'customer@example.test' && $n->url === $result['url']
            && $mail->subject === 'Would you share your experience with Suleman Sons?'
            && str_contains($html, 'Assalam-o-Alaikum Bilal Ahmed') && str_contains($html, 'href="'.e($result['url']).'"');
    });

    // A switched-off customer template blocks the email (the WhatsApp link still works).
    EmailTemplate::query()->where('key', 'review_request_customer')->update(['is_active' => false]);
    expect(fn () => app(RequestReview::class)->handle($lead, $sales, RequestReview::VIA_EMAIL))->toThrow(ValidationException::class);
    EmailTemplate::query()->where('key', 'review_request_customer')->update(['is_active' => true]);

    // The page: site layout, noindex, the form.
    $this->get('/review/'.$token)->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<meta name="robots" content="noindex">', false)
        ->assertSee('id="review-form"', false)
        ->assertSee('site/css/site.css', false)
        ->assertSee('I agree that Suleman Sons may publish this review');

    // Validation errors are shown per field; nothing is stored.
    $this->from('/review/'.$token)->post('/review/'.$token, ['display_name' => 'Bilal A.', 'body' => 'Too short'])
        ->assertRedirect('/review/'.$token)->assertSessionHasErrors(['body', 'consent']);
    expect(Review::query()->count())->toBe(0);

    $this->post('/review/'.$token, ['display_name' => 'Bilal A.', 'city' => 'Gujranwala', 'rating' => '5', 'body' => 'They built our house carefully and kept us informed every week.', 'consent' => '1'])
        ->assertRedirect('/review/'.$token);
    $review = Review::query()->sole();
    expect($review->status)->toBe(ReviewStatus::Pending)
        ->and($review->lead_id)->toBe($lead->id)
        ->and($review->customer_name)->toBe('Bilal Ahmed')
        ->and($review->source)->toBe(ReviewSource::ReviewLink)
        ->and($review->consent_given)->toBeTrue()
        ->and($review->verified_at)->toBeNull()
        ->and($request->fresh()->used_at)->not->toBeNull()
        ->and($request->fresh()->review_id)->toBe($review->id);
    // 9.4 rule "Review submitted → admins (database)".
    Notification::assertSentTo($admin, RuleEventNotification::class, fn (RuleEventNotification $n, array $channels): bool => $channels === ['database']);
    Notification::assertNotSentTo($sales, RuleEventNotification::class);

    // Pending: invisible everywhere, even with the section in "reviews" mode (falls back to commitments).
    setReviewsMode('reviews');
    $this->getJson('/api/v1/reviews')->assertOk()->assertExactJson(['data' => []]);
    $home = $this->get('/')->assertOk()->getContent();
    expect(reviewsSectionHtml($home))->toBe(reviewsSectionHtml($homeBefore))
        ->and($home)->not->toContain('They built our house carefully')
        ->and(SitePayload::site('en')['reviews_mode'])->toBe('commitments');

    // The link is used once.
    $this->get('/review/'.$token)->assertStatus(410)->assertSee('already been used');
    $this->post('/review/'.$token, ['display_name' => 'X', 'body' => str_repeat('x', 30), 'consent' => '1'])->assertStatus(410);

    // Approval (approve_review): auto-verified via the won lead; now public in the API, the page and the JSON-LD.
    expect(fn () => ReviewWorkflow::approve($review, $sales))->toThrow(AuthorizationException::class);
    ReviewWorkflow::approve($review, staff('admin'));
    $review->refresh();
    expect($review->verified_at)->not->toBeNull()->and($review->verified_by)->toBeNull()->and($review->isPublishable())->toBeTrue();

    $this->getJson('/api/v1/reviews')->assertOk()->assertJsonPath('data.0.display_name', 'Bilal A.')->assertJsonPath('data.0.rating', 5);
    $home = $this->get('/')->assertOk()->getContent();
    $section = reviewsSectionHtml($home);
    expect($section)->toContain('They built our house carefully')->toContain('Bilal A., Gujranwala')
        ->not->toContain('data-sample="true"')
        ->and($home)->toContain('"@type":"Review"')->not->toContain('AggregateRating');
    expect(SitePayload::site('en'))->reviews_mode->toBe('reviews')->reviews->toHaveCount(1);
});

it('M12: unknown and expired links, the honeypot and the JSON endpoint', function (): void {
    $lead = Lead::factory()->status('won')->create(['email' => null]);
    $result = app(RequestReview::class)->handle($lead, staff('admin'), RequestReview::VIA_WHATSAPP);
    $token = (string) str($result['url'])->afterLast('/review/');
    expect($result['whatsapp_url'])->toStartWith('https://wa.me/')->toContain(rawurlencode($result['url']));
    expect(fn () => app(RequestReview::class)->handle($lead, staff('admin'), RequestReview::VIA_EMAIL))->toThrow(ValidationException::class);

    $this->get('/review/'.str_repeat('a', 48))->assertNotFound()->assertSee('not valid');
    $this->postJson('/api/v1/reviews/'.str_repeat('a', 48), [])->assertNotFound();

    // 422 with the field messages, verbatim.
    $this->postJson('/api/v1/reviews/'.$token, ['display_name' => 'B'])->assertUnprocessable()
        ->assertJsonValidationErrors(['display_name', 'body', 'consent'])
        ->assertJsonPath('errors.consent.0', 'Please tick the box to allow us to publish your review.');

    // Honeypot: the same 201 body, nothing stored, the link stays usable.
    $bot = $this->postJson('/api/v1/reviews/'.$token, ['display_name' => 'Bot', 'body' => str_repeat('spam ', 10), 'consent' => true, 'company_website' => 'http://spam.test'])
        ->assertCreated()->json();
    expect(Review::query()->count())->toBe(0);
    $real = $this->postJson('/api/v1/reviews/'.$token, ['display_name' => 'Sana R.', 'body' => 'Honest and clear about every stage of the work.', 'consent' => true])
        ->assertCreated()->json();
    expect(array_keys($bot))->toBe(array_keys($real))->and($bot['message'])->toBe($real['message'])
        ->and(Review::query()->sole()->status)->toBe(ReviewStatus::Pending);

    // Expired.
    $expired = app(RequestReview::class)->handle($lead, staff('admin'), RequestReview::VIA_WHATSAPP);
    $expired['request']->forceFill(['expires_at' => now()->subMinute()])->save();
    $this->get($expired['url'])->assertStatus(410)->assertSee('expired');
});

it('M12: the reviews section mode falls back to commitments and AggregateRating needs 5 rated publishable reviews', function (): void {
    $before = reviewsSectionHtml($this->get('/')->getContent());
    expect($before)->toContain('data-sample="true"')->toContain('Our commitments');

    foreach (['reviews', 'both'] as $mode) {
        setReviewsMode($mode);
        expect(reviewsSectionHtml($this->get('/')->getContent()))->toBe($before);
    }

    $approved = ['status' => ReviewStatus::Approved, 'approved_at' => now(), 'verified_at' => now()];
    foreach ([5, 4, 5, 4] as $i => $rating) {
        makeReview(['display_name' => "Customer {$i}.", 'rating' => $rating, 'body' => ['en' => "Review number {$i} written by a real customer."]], $approved);
    }
    ContentVersion::bump();

    // "both": reviews first, then the commitment cards (still labelled as samples).
    $html = $this->get('/')->getContent();
    $section = reviewsSectionHtml($html);
    expect($section)->toContain('Review number 0')->toContain('data-sample="true"')->toContain('Customer reviews')
        ->and($html)->toContain('"@type":"Review"')->not->toContain('AggregateRating');

    makeReview(['display_name' => 'Customer 5.', 'rating' => 3], $approved);
    makeReview(['display_name' => 'Unrated U.', 'rating' => null], $approved);
    makeReview(['display_name' => 'Pending rated.', 'rating' => 1]);
    ContentVersion::bump();
    $html = $this->get('/')->getContent();
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $graph = json_decode($m[1], true)['@graph'];
    $org = collect($graph)->firstWhere('@id', url('/').'/#org') ?? collect($graph)->first(fn ($n) => str_ends_with((string) ($n['@id'] ?? ''), '#org'));
    expect($org['aggregateRating'])->toBe(['@type' => 'AggregateRating', 'ratingValue' => 4.2, 'reviewCount' => 5, 'bestRating' => 5, 'worstRating' => 1])
        ->and(collect($graph)->where('@type', 'Review')->count())->toBe(6);

    // A hidden section emits no review markup at all.
    PageSection::query()->where('anchor_id', 'customer-reviews')->update(['is_visible' => false]);
    ContentVersion::bump();
    expect($this->get('/')->getContent())->not->toContain('"@type":"Review"')->not->toContain('AggregateRating');
    expect(JsonLdBuilder::reviews([makeReview()], url('/'))['nodes'])->toBe([]);
});

it('M12 admin: request review on a won lead, pending manual entry by sales, approval by admins only', function (): void {
    Notification::fake();
    $lead = Lead::factory()->status('won')->create(['email' => 'c@example.test']);
    $open = Lead::factory()->status('contacted')->create();

    $this->actingAs($sales = staff('sales'));
    Livewire::test(ViewLead::class, ['record' => $open->getRouteKey()])->assertActionHidden('requestReview');
    Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])
        ->assertActionVisible('requestReview')
        ->callAction('requestReview', ['via' => RequestReview::VIA_EMAIL])
        ->assertHasNoActionErrors();
    expect(ReviewRequest::query()->where('lead_id', $lead->id)->count())->toBe(1);
    Notification::assertSentTimes(ReviewRequestNotification::class, 1);

    // Sales may add a review (always pending) but not edit or approve it.
    Livewire::test(CreateReview::class)
        ->fillForm([
            'display_name' => 'Usman T.', 'city' => 'Gujranwala', 'customer_name' => 'Usman Tariq', 'rating' => 5,
            'body' => 'Copied exactly from the customer\'s Google review.', 'source' => 'google',
            'source_url' => 'https://maps.google.com/review/xyz', 'consent_given' => true, 'consent_method' => 'public_platform', 'consent_at' => now(),
        ])
        ->call('create')
        ->assertHasNoFormErrors();
    $review = Review::query()->sole();
    expect($review->status)->toBe(ReviewStatus::Pending)->and($review->text('en'))->toBe('Copied exactly from the customer\'s Google review.');
    $this->get(ReviewResource::getUrl('edit', ['record' => $review]))->assertForbidden();

    // content_editor: read only.
    $this->actingAs(staff('content_editor'))->get('/admin/reviews')->assertOk();
    $this->get('/admin/reviews/create')->assertForbidden();

    // Admin A verifies, admin B approves (A sees no approve action).
    $this->actingAs($a = staff('admin'));
    Livewire::test(EditReview::class, ['record' => $review->getRouteKey()])
        ->assertActionVisible('verify')
        ->callAction('verify')
        ->assertActionHidden('approve');
    expect($review->fresh()->verified_by)->toBe($a->id);

    $this->actingAs(staff('admin'));
    Livewire::test(EditReview::class, ['record' => $review->getRouteKey()])
        ->assertFormSet(['body' => 'Copied exactly from the customer\'s Google review.'])
        ->callAction('approve');
    expect($review->fresh()->isPublishable())->toBeTrue();

    // Editing the text of an approved review sends it back for checking.
    Livewire::test(EditReview::class, ['record' => $review->getRouteKey()])
        ->fillForm(['body' => 'Changed words.'])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($review->fresh()->status)->toBe(ReviewStatus::Pending)->and($review->fresh()->isPublishable())->toBeFalse();
});
