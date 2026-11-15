<?php

declare(strict_types=1);

use App\Console\Commands\AnonymizeOldLeads;
use App\Models\EmailLog;
use App\Models\Lead;
use App\Models\LeadSubmission;
use App\Models\Quotation;
use App\Models\TrackingEvent;
use App\Settings\LeadSettings;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

/*
 * Track J (Phase 2): BACKEND-PLAN 8.9 data retention, `leads:anonymize-old`.
 */

beforeEach(function (): void {
    Storage::fake((string) config('ss.leads.private_disk', 'local'));
    config(['ss.retention.lost_months' => null]);
    $settings = app(LeadSettings::class);
    $settings->retention_months_lost = null;
    $settings->save();
});

function retentionTestLead(string $status, int $monthsAgo, array $extra = []): Lead
{
    $lead = Lead::factory()->status($status)->create([
        'email' => 'person'.random_int(1000, 9999).'@example.com',
        'details' => 'Call me on 0300 1234567 after 6pm.',
        'referrer' => 'https://example.com/ref',
        'landing_page' => '/?utm_source=test',
        'gclid' => 'gclid-123',
        'user_agent' => 'Mozilla/5.0 test',
        'ip_hash' => str_repeat('a', 64),
        'utm_source' => 'test',
        'closed_at' => in_array($status, ['lost', 'won'], true) ? now()->subMonths($monthsAgo) : null,
    ] + $extra);
    $lead->forceFill(['created_at' => now()->subMonths($monthsAgo)->subDay()])->saveQuietly();

    LeadSubmission::query()->create([
        'reference' => 'SS-S-'.$lead->id, 'lead_id' => $lead->id, 'form' => 'enquiry',
        'payload' => ['name' => $lead->name, 'phone' => $lead->phone], 'assistant_answers' => ['q1' => 'mine'],
        'ip_hash' => str_repeat('b', 64), 'user_agent' => 'Mozilla/5.0 test',
    ]);
    TrackingEvent::query()->create(['event' => 'enquiry_submitted', 'lead_id' => $lead->id, 'session_id' => 'sess-1', 'ip_hash' => str_repeat('c', 64), 'user_agent' => 'UA']);
    $lead->addMedia(UploadedFile::fake()->createWithContent('plan.pdf', "%PDF-1.4\n%%EOF"))->toMediaCollection(Lead::DRAWINGS);

    return $lead->fresh();
}

it('does nothing while no retention period is set (8.9 default: keep)', function (): void {
    $lead = retentionTestLead('lost', 36);

    $this->artisan('leads:anonymize-old')->expectsOutputToContain('No retention period set')->assertSuccessful();

    expect($lead->fresh()->name)->not->toBe('[removed]')->and($lead->fresh()->anonymized_at)->toBeNull()
        ->and(AnonymizeOldLeads::retentionMonths())->toBeNull();
});

it('lists candidates in a dry run without changing anything', function (): void {
    app(LeadSettings::class)->fill(['retention_months_lost' => 12])->save();
    $lost = retentionTestLead('lost', 13);
    $spam = retentionTestLead('spam', 14);
    retentionTestLead('lost', 6);
    retentionTestLead('won', 24);
    $activities = Activity::query()->count();

    $this->artisan('leads:anonymize-old --dry-run')
        ->expectsOutputToContain('Dry run: 2 lead(s)')
        ->expectsOutputToContain($lost->reference)
        ->expectsOutputToContain($spam->reference)
        ->assertSuccessful();

    expect($lost->fresh()->name)->toBe($lost->name)->and($lost->fresh()->anonymized_at)->toBeNull()
        ->and(Activity::query()->count())->toBe($activities);
});

it('anonymizes old lost and spam leads, keeps the rest, and writes the audit log', function (): void {
    app(LeadSettings::class)->fill(['retention_months_lost' => 12])->save();
    $lost = retentionTestLead('lost', 13);
    $spam = retentionTestLead('spam', 14);
    $spam->delete(); // soft-deleted leads are included
    $recent = retentionTestLead('lost', 6);
    $won = retentionTestLead('won', 24);
    $open = retentionTestLead('new', 24);
    $quotation = Quotation::factory()->create(['lead_id' => $lost->id]);
    EmailLog::query()->create(['to_address' => $lost->email, 'subject' => 'Your quotation', 'status' => 'sent', 'related_type' => $quotation->getMorphClass(), 'related_id' => $quotation->id, 'sent_at' => now()]);
    $otherLog = EmailLog::query()->create(['to_address' => 'keep@example.com', 'subject' => 'Other', 'status' => 'sent', 'sent_at' => now()]);

    $this->artisan('leads:anonymize-old')->expectsOutputToContain('Anonymized 2 lead(s)')->assertSuccessful();

    foreach ([$lost, $spam] as $before) {
        $after = Lead::withTrashed()->find($before->id);
        expect($after->name)->toBe('[removed]')
            ->and($after->phone)->toBe('[removed]')
            ->and($after->phone_e164)->toBe('')
            ->and($after->email)->toBeNull()
            ->and($after->city_location)->toBe('[removed]')
            ->and($after->details)->toBeNull()
            ->and($after->referrer)->toBeNull()
            ->and($after->landing_page)->toBeNull()
            ->and($after->gclid)->toBeNull()
            ->and($after->user_agent)->toBeNull()
            ->and($after->ip_hash)->toBeNull()
            ->and($after->anonymized_at)->not->toBeNull()
            // Kept for reports.
            ->and($after->reference)->toBe($before->reference)
            ->and($after->status)->toBe($before->status)
            ->and($after->utm_source)->toBe('test')
            ->and($after->getMedia(Lead::DRAWINGS))->toHaveCount(0);

        $submission = LeadSubmission::query()->where('lead_id', $before->id)->first();
        expect($submission->payload)->toBe(['anonymized' => true])
            ->and($submission->assistant_answers)->toBeNull()
            ->and($submission->ip_hash)->toBeNull()
            ->and($submission->user_agent)->toBeNull();

        $event = TrackingEvent::query()->where('lead_id', $before->id)->first();
        expect($event->ip_hash)->toBeNull()->and($event->session_id)->toBeNull()->and($event->user_agent)->toBeNull();

        expect(Activity::query()->where('log_name', 'leads')->where('event', 'anonymized')
            ->where('subject_type', $before->getMorphClass())->where('subject_id', $before->id)->exists())->toBeTrue();
    }

    expect(EmailLog::query()->where('related_id', $quotation->id)->value('to_address'))->toBe('[removed]')
        ->and($otherLog->fresh()->to_address)->toBe('keep@example.com');

    foreach ([$recent, $won, $open] as $kept) {
        expect($kept->fresh()->name)->toBe($kept->name)
            ->and($kept->fresh()->email)->toBe($kept->email)
            ->and($kept->fresh()->anonymized_at)->toBeNull()
            ->and($kept->fresh()->getMedia(Lead::DRAWINGS))->toHaveCount(1);
    }

    $summary = Activity::query()->where('log_name', 'leads')->where('event', 'anonymized')->whereNull('subject_id')->latest('id')->first();
    expect($summary)->not->toBeNull()
        ->and($summary->properties['count'])->toBe(2)
        ->and($summary->properties['retention_months'])->toBe(12)
        // No personal data in the audit entries.
        ->and(json_encode(Activity::query()->where('event', 'anonymized')->pluck('properties')))->not->toContain($lost->phone);

    // Idempotent: already anonymized leads are skipped.
    $this->artisan('leads:anonymize-old')->expectsOutputToContain('Anonymized 0 lead(s)')->assertSuccessful();
});

it('takes the retention from --months, then settings, then config', function (): void {
    $lead = retentionTestLead('lost', 5);

    config(['ss.retention.lost_months' => 48]);
    expect(AnonymizeOldLeads::retentionMonths())->toBe(48);
    app(LeadSettings::class)->fill(['retention_months_lost' => 24])->save();
    expect(AnonymizeOldLeads::retentionMonths())->toBe(24);

    $this->artisan('leads:anonymize-old')->expectsOutputToContain('Anonymized 0 lead(s)')->assertSuccessful();
    $this->artisan('leads:anonymize-old --months=4')->expectsOutputToContain('Anonymized 1 lead(s)')->assertSuccessful();

    expect($lead->fresh()->name)->toBe('[removed]');
});

it('is scheduled monthly and only runs when a retention period is set (15.5)', function (): void {
    $event = collect(app(Schedule::class)->events())->first(fn ($e): bool => str_contains((string) $e->command, 'leads:anonymize-old'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('30 5 1 * *')
        ->and($event->filtersPass($this->app))->toBeFalse();

    app(LeadSettings::class)->fill(['retention_months_lost' => 12])->save();
    expect($event->filtersPass($this->app))->toBeTrue();
});
