<?php

declare(strict_types=1);

namespace App\Actions\Reviews;

use App\Enums\NotificationEvent;
use App\Enums\ReviewSource;
use App\Enums\ReviewStatus;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Review;
use App\Models\ReviewRequest;
use App\Services\Notifications\RuleEngine;
use App\Services\Spam\IpHasher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * 6.12: a customer submits the /review/{token} form (Blade page or POST /api/v1/reviews/{token}).
 * The review arrives pending, linked to the request's won lead (the lead is its verification;
 * verified_at is set at approval). Consent is required. The request is used once.
 */
final class SubmitReview
{
    public const HONEYPOT = 'company_website';

    public const THANK_YOU = 'Thank you. Your review has reached Suleman Sons. We will publish it only after our team has checked it, and only with the name you chose.';

    /** Token state: 'ok', 'invalid' (unknown), 'expired' or 'used'. */
    public static function state(?ReviewRequest $request): string
    {
        return match (true) {
            $request === null || $request->lead === null => 'invalid',
            $request->used_at !== null => 'used',
            $request->expires_at->isPast() => 'expired',
            default => 'ok',
        };
    }

    public static function message(string $state): string
    {
        return match ($state) {
            'used' => 'This review link has already been used. Thank you for your review.',
            'expired' => 'This review link has expired. Please ask Suleman Sons for a new link.',
            default => 'This review link is not valid. Please check the link in your message.',
        };
    }

    /** @return array<string, list<string>|string> */
    public static function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'min:2', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'body' => ['required', 'string', 'min:20', 'max:2000'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'consent' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'display_name.required' => 'Please enter the name we may show with your review.',
            'body.required' => 'Please write a few lines about your experience.',
            'body.min' => 'Please write at least 20 characters.',
            'consent.accepted' => 'Please tick the box to allow us to publish your review.',
        ];
    }

    /**
     * A filled honeypot: the caller answers exactly like a success, and nothing is stored.
     *
     * @param  array<string, mixed>  $input
     */
    public static function isBot(array $input): bool
    {
        return filled($input[self::HONEYPOT] ?? null);
    }

    /**
     * Validates and stores the review (throws ValidationException with the field messages).
     *
     * @param  array<string, mixed>  $input
     */
    public function handle(ReviewRequest $request, array $input, ?string $ip = null): Review
    {
        $data = Validator::make($input, self::rules(), self::messages(), [
            'display_name' => 'name to display',
            'body' => 'review',
        ])->validate();

        $review = DB::transaction(function () use ($request, $data, $ip): Review {
            $locked = ReviewRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->used_at !== null) {
                abort(410, self::message('used'));
            }

            $lead = $request->lead;
            $review = new Review([
                'lead_id' => $lead?->getKey(),
                'customer_name' => mb_substr((string) ($lead?->name ?: $data['display_name']), 0, 120),
                'display_name' => trim(strip_tags((string) $data['display_name'])),
                'city' => filled($data['city'] ?? null) ? trim(strip_tags((string) $data['city'])) : null,
                'rating' => isset($data['rating']) && $data['rating'] !== '' ? (int) $data['rating'] : null,
                'body' => ['en' => trim(strip_tags((string) $data['body']))],
                'source' => ReviewSource::ReviewLink,
                'consent_given' => true,
                'consent_at' => now(),
                'consent_method' => 'review_form',
            ]);
            $review->forceFill(['status' => ReviewStatus::Pending, 'submitted_ip_hash' => IpHasher::hash($ip)])->save();

            $locked->forceFill(['used_at' => now(), 'review_id' => $review->getKey()])->save();

            return $review;
        });

        self::notifyStaff($review);

        return $review;
    }

    /**
     * 9.4 rule event review.submitted (seeded rule: admins, database). Best effort: a notification failure
     * never loses the customer's review.
     */
    private static function notifyStaff(Review $review): void
    {
        try {
            app(RuleEngine::class)->dispatch(NotificationEvent::ReviewSubmitted->value, [
                'lead' => $review->lead,
                'title' => 'New review to check: '.$review->display_name,
                'body' => $review->byline().' wrote a review. It stays hidden until it is approved.',
                'url' => ReviewResource::getUrl('edit', ['record' => $review], panel: 'admin'),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
