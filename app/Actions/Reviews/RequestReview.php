<?php

declare(strict_types=1);

namespace App\Actions\Reviews;

use App\Actions\Leads\AddLeadNote;
use App\Enums\LeadNoteType;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\Review;
use App\Models\ReviewRequest;
use App\Models\User;
use App\Notifications\Reviews\ReviewRequestNotification;
use App\Services\Mail\TemplateRenderer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * 6.12 review request flow: only for a won lead. Creates review_requests (sha256 token hash, expires
 * after 30 days) and either emails the customer the /review/{token} link (queued, Appendix C
 * review_request_customer) or returns the link and a WhatsApp share URL for staff to send by hand.
 * The plain token is never stored; it exists only in the returned link.
 */
final class RequestReview
{
    public const VIA_EMAIL = 'email';

    public const VIA_WHATSAPP = 'whatsapp_link';

    /** @return array{request: ReviewRequest, url: string, whatsapp_url: ?string} */
    public function handle(Lead $lead, User $by, string $via = self::VIA_EMAIL): array
    {
        if (! $by->can('create', Review::class)) {
            throw new AuthorizationException('You do not have permission to request reviews.');
        }

        if ($lead->status !== LeadStatus::Won) {
            throw ValidationException::withMessages(['lead' => 'Reviews can only be requested from a won lead.']);
        }

        if (! in_array($via, [self::VIA_EMAIL, self::VIA_WHATSAPP], true)) {
            throw ValidationException::withMessages(['via' => 'Choose email or a WhatsApp link.']);
        }

        if ($via === self::VIA_EMAIL && blank($lead->email)) {
            throw ValidationException::withMessages(['via' => 'This lead has no email address. Copy the WhatsApp link instead.']);
        }

        // Customer templates are sent only while active (8.7 / email template editor).
        if ($via === self::VIA_EMAIL && ! app(TemplateRenderer::class)->isActive(ReviewRequestNotification::TEMPLATE)) {
            throw ValidationException::withMessages(['via' => 'The "Review request (customer)" email template is switched off. Copy the WhatsApp link instead.']);
        }

        $token = Str::random(48);
        $request = ReviewRequest::query()->create([
            'lead_id' => $lead->getKey(),
            'token_hash' => ReviewRequest::hashToken($token),
            'sent_by' => $by->getKey(),
            'sent_via' => $via,
            'sent_at' => now(),
            'expires_at' => now()->addDays(ReviewRequest::VALID_DAYS),
        ]);

        $url = self::url($token);

        if ($via === self::VIA_EMAIL) {
            Notification::route('mail', (string) $lead->email)->notify(new ReviewRequestNotification((string) $lead->name, $url, (string) ($lead->locale ?: 'en')));
        }

        app(AddLeadNote::class)->handle(
            $lead,
            $via === self::VIA_EMAIL ? LeadNoteType::Email : LeadNoteType::Whatsapp,
            $via === self::VIA_EMAIL ? 'Review request emailed to the customer (link valid for 30 days).' : 'Review request link created for WhatsApp (valid for 30 days).',
            $by,
        );
        activity('reviews')->performedOn($lead)->causedBy($by)->event('review_requested')
            ->withProperties(['via' => $via, 'request_id' => $request->getKey()])->log('Review requested');

        return ['request' => $request, 'url' => $url, 'whatsapp_url' => self::whatsappUrl($lead, $url)];
    }

    public static function url(string $token): string
    {
        return route('site.review.show', ['token' => $token]);
    }

    private static function whatsappUrl(Lead $lead, string $url): ?string
    {
        $base = $lead->whatsappUrl();
        if ($base === null) {
            return null;
        }

        $text = 'Assalam-o-Alaikum '.$lead->name.', if you are happy to, you can write a few lines about building with Suleman Sons. We only publish reviews with your permission: '.$url;

        return $base.'?text='.rawurlencode($text);
    }
}
