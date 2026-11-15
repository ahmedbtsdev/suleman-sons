<?php

declare(strict_types=1);

namespace App\Actions\Leads;

use App\Actions\Estimates\SendEstimateToCustomer;
use App\Enums\EstimateSource;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Exceptions\Leads\PhoneRateLimited;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\LeadSubmission;
use App\Services\Leads\DuplicateDetector;
use App\Services\Leads\LeadPresenter;
use App\Services\Leads\LeadReference;
use App\Services\Leads\LeadRouter;
use App\Services\Leads\PhoneNormalizer;
use App\Services\Spam\CaptchaVerifier;
use App\Services\Spam\IpHasher;
use App\Services\Spam\SpamGuard;
use App\Settings\LeadSettings;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Every public lead submission (8.1, 8.5, 8.8): enquiries and callbacks.
 *
 *  - per-phone limit (3/hour, 12.4) → PhoneRateLimited (429 with the friendly message);
 *  - honeypot, too-fast (client-measured form_elapsed_ms), failed captcha and SpamGuard score → the
 *    submission is stored as a spam lead and nobody is notified, while the caller gets the same 201;
 *  - captcha provider down → accepted, flagged captcha_unverified;
 *  - duplicate open lead → the submission attaches to it (submissions_count++, empty fields filled,
 *    timeline entry, assignee notified); a closed lead with the same phone → new lead with previous_lead_id;
 *  - estimate_token links the estimate (estimates.lead_id, leads.latest_estimate_id);
 *  - the drawing goes to the private disk (medialibrary collection "drawings").
 *
 * The DB writes are synchronous; notifications are queued after commit (15.3). Returns the public
 * per-submission reference (SS-L-YYYY-NNNNN).
 */
final class CreateLeadFromSubmission
{
    public const FORM_ENQUIRY = 'enquiry';

    public const FORM_CALLBACK = 'callback';

    public function __construct(
        private readonly SpamGuard $spamGuard,
        private readonly CaptchaVerifier $captcha,
        private readonly DuplicateDetector $duplicates,
        private readonly LeadRouter $router, // M10: the router also assigns (rule, else round robin)
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated request data (see the Form Requests)
     */
    public function handle(array $data, string $form, Request $request, ?UploadedFile $drawing = null): string
    {
        $phoneE164 = (string) PhoneNormalizer::toE164((string) $data['phone']);
        $this->throttlePhone($phoneE164);

        $email = filled($data['email'] ?? null) ? mb_strtolower(trim((string) $data['email'])) : null;
        $source = $form === self::FORM_CALLBACK
            ? LeadSource::Callback
            : (LeadSource::tryFrom((string) ($data['source'] ?? '')) ?? LeadSource::EnquiryForm);
        if (! in_array($source->value, [...LeadSource::API_ENQUIRY, LeadSource::Callback->value], true)) {
            $source = LeadSource::EnquiryForm;
        }

        // 8.8 spam layers.
        $honeypot = filled($data['company_website'] ?? null);
        $elapsed = $data['form_elapsed_ms'] ?? null;
        $tooFast = is_numeric($elapsed) && (int) $elapsed < $this->minFormMs();
        $captcha = $this->captcha->verify($request);
        $heuristics = $this->spamGuard->score([
            'name' => $data['name'] ?? null,
            'email' => $email,
            'phone_e164' => $phoneE164,
            'details' => $data['details'] ?? ($data['note'] ?? null),
            'other' => [$data['location'] ?? null, $data['plot_size'] ?? null, $data['budget'] ?? null],
            'form_elapsed_ms' => $elapsed,
        ]);
        $isSpam = $honeypot || $tooFast || $captcha === CaptchaVerifier::FAILED
            || $heuristics['score'] >= $this->spamGuard->threshold();

        $utm = is_array($data['utm'] ?? null) ? $data['utm'] : [];
        $ipHash = IpHasher::hash((string) $request->ip());
        $userAgent = Str::limit((string) $request->userAgent(), 250, '');

        $attributes = array_filter([
            'name' => Str::limit(trim((string) $data['name']), 120, ''),
            'phone' => Str::limit(trim((string) $data['phone']), 30, ''),
            'phone_e164' => $phoneE164,
            'email' => $email,
            'city_location' => Str::limit(trim((string) ($data['location'] ?? '')), 255, ''),
            'project_type' => Str::limit(trim((string) ($data['project_type'] ?? ($form === self::FORM_CALLBACK ? 'Callback request' : ''))), 80, ''),
            'plot_size_text' => self::str($data['plot_size'] ?? null, 120),
            'floors_text' => self::str($data['floors'] ?? null, 60),
            'construction_type' => self::str($data['construction_type'] ?? null, 60),
            'budget_text' => self::str($data['budget'] ?? null, 120),
            'start_timeframe' => self::str($data['start'] ?? null, 60),
            'preferred_contact_time' => self::str($data['preferred_time'] ?? null, 60),
            'details' => filled($data['details'] ?? null) ? (string) $data['details'] : (filled($data['note'] ?? null) ? (string) $data['note'] : null),
            'utm_source' => self::str($utm['utm_source'] ?? null, 120),
            'utm_medium' => self::str($utm['utm_medium'] ?? null, 120),
            'utm_campaign' => self::str($utm['utm_campaign'] ?? null, 120),
            'utm_term' => self::str($utm['utm_term'] ?? null, 120),
            'utm_content' => self::str($utm['utm_content'] ?? null, 120),
            'gclid' => self::str($utm['gclid'] ?? null, 255),
            'fbclid' => self::str($utm['fbclid'] ?? null, 255),
            'referrer' => self::str($data['referrer'] ?? ($utm['referrer'] ?? null), 500),
            'landing_page' => self::str($data['landing_page'] ?? ($utm['landing_page'] ?? null), 500),
        ], fn ($v) => $v !== null);

        $reference = LeadReference::next();

        [$lead, $isRepeat, $linkedEstimate] = DB::transaction(function () use (
            $attributes, $data, $form, $source, $isSpam, $honeypot, $tooFast, $captcha, $heuristics, $utm, $ipHash,
            $userAgent, $reference, $phoneE164, $email, $drawing
        ): array {
            $existing = $isSpam ? null : $this->duplicates->findOpen($phoneE164, $email);
            $now = now();

            if ($existing !== null) {
                $lead = $existing;
                // Fill empty fields only: staff edits are never overwritten.
                $fill = [];
                foreach ($attributes as $key => $value) {
                    if (blank($lead->{$key})) {
                        $fill[$key] = $value;
                    }
                }
                $fill['submissions_count'] = $lead->submissions_count + 1;
                $fill['last_submission_at'] = $now;
                if ($captcha === CaptchaVerifier::UNAVAILABLE) {
                    $fill['captcha_unverified'] = true;
                }
                $lead->forceFill($fill)->save();

                $lead->notes()->create([
                    'type' => 'note',
                    'body' => "Repeat enquiry via {$source->getLabel()} ({$reference}).",
                    'occurred_at' => $now,
                ]);
            } else {
                $previous = $isSpam ? null : $this->duplicates->findClosedByPhone($phoneE164);
                $lead = new Lead;
                $lead->forceFill(array_merge($attributes, [
                    'reference' => $reference,
                    'status' => $isSpam ? LeadStatus::Spam->value : LeadStatus::New->value,
                    'source' => $source->value,
                    'is_spam' => $isSpam,
                    'spam_score' => $heuristics['score'],
                    'captcha_unverified' => $captcha === CaptchaVerifier::UNAVAILABLE,
                    'previous_lead_id' => $previous?->getKey(),
                    'submissions_count' => 1,
                    'last_submission_at' => $now,
                    'locale' => in_array($data['locale'] ?? 'en', (array) config('app.supported_locales', ['en']), true) ? ($data['locale'] ?? 'en') : 'en',
                    'ip_hash' => $ipHash,
                    'user_agent' => $userAgent,
                ]))->save();
            }

            $estimate = $this->linkEstimate($lead, $data['estimate_token'] ?? null);

            LeadSubmission::query()->create([
                'reference' => $reference,
                'lead_id' => $lead->getKey(),
                'form' => $form,
                'payload' => self::payload($data, $drawing),
                'assistant_answers' => is_array($data['assistant_answers'] ?? null) ? $data['assistant_answers'] : null,
                'estimate_id' => $estimate?->getKey(),
                'honeypot_tripped' => $honeypot,
                'too_fast' => $tooFast,
                'captcha_passed' => match ($captcha) {
                    CaptchaVerifier::PASSED => true,
                    CaptchaVerifier::FAILED => false,
                    default => null,
                },
                'ip_hash' => $ipHash,
                'user_agent' => $userAgent,
                'utm' => $utm === [] ? null : $utm,
            ]);

            if ($drawing !== null) {
                $lead->addMedia($drawing)
                    ->usingFileName(Str::random(32).'.'.strtolower((string) $drawing->getClientOriginalExtension()))
                    ->usingName(Str::limit((string) $drawing->getClientOriginalName(), 180, ''))
                    ->withCustomProperties(['submission' => $reference])
                    ->toMediaCollection(Lead::DRAWINGS);
            }

            return [$lead, $existing !== null, $estimate];
        });

        Log::channel('leads')->info('lead submission', [
            'submission' => $reference,
            'lead' => $lead->reference,
            'form' => $form,
            'repeat' => $isRepeat,
            'spam' => $isSpam,
            'reasons' => array_values(array_filter([$honeypot ? 'honeypot' : null, $tooFast ? 'too_fast' : null,
                $captcha === CaptchaVerifier::FAILED ? 'captcha' : null, ...$heuristics['reasons']])),
        ]);

        if (! $isSpam) {
            if ($isRepeat) {
                $this->router->repeatSubmission($lead, $reference, $source->getLabel(), $email);
            } else {
                // Rule assignment, else round robin, happens inside the router (M10, 9.4).
                $this->router->newLead($lead->fresh() ?? $lead, $reference, $email);
            }

            // M9 (7.10): "Email me a copy of this estimate" (queued PDF mail; price rules in EstimatePresenter).
            if ($linkedEstimate !== null && $email !== null && ($data['email_estimate_copy'] ?? false) === true
                && SendEstimateToCustomer::enabled()) {
                SendEstimateToCustomer::dispatch($linkedEstimate, $email, (string) $lead->name);
            }
        }

        return $reference;
    }

    /** 7.10: link the calculator's estimate to the lead and put its summary on the timeline. */
    private function linkEstimate(Lead $lead, mixed $token): ?Estimate
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        $estimate = Estimate::query()->where('token', $token)
            ->where('source', EstimateSource::Public->value)
            ->where(fn ($q) => $q->whereNull('lead_id')->orWhere('lead_id', $lead->getKey()))
            ->lockForUpdate()
            ->first();

        if ($estimate === null) {
            return null;
        }

        $estimate->forceFill(['lead_id' => $lead->getKey()])->save();
        $lead->forceFill(['latest_estimate_id' => $estimate->getKey()])->save();

        $lead->notes()->create([
            'type' => 'note',
            'body' => LeadPresenter::estimateSummary($estimate),
            'occurred_at' => now(),
        ]);

        return $estimate;
    }

    /** 12.4: 3 submissions per normalized phone per hour. */
    private function throttlePhone(string $phoneE164): void
    {
        $key = 'enquiry-phone:'.sha1($phoneE164);
        $max = (int) config('ss.leads.per_phone_per_hour', 3);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw new PhoneRateLimited(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, 3600);
    }

    private function minFormMs(): int
    {
        try {
            return max(0, app(LeadSettings::class)->min_form_seconds) * 1000;
        } catch (Throwable) {
            return 3000;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function payload(array $data, ?UploadedFile $drawing): array
    {
        unset($data['cf-turnstile-response'], $data['g-recaptcha-response']);
        if ($drawing !== null) {
            $data['drawing'] = [
                'original_name' => Str::limit((string) $drawing->getClientOriginalName(), 180, ''),
                'size' => $drawing->getSize(),
                'mime' => $drawing->getMimeType(),
            ];
        }

        return $data;
    }

    private static function str(mixed $value, int $max): ?string
    {
        if ($value === null || is_array($value)) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : Str::limit($value, $max, '');
    }
}
