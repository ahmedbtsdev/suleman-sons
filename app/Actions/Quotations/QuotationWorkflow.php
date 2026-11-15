<?php

declare(strict_types=1);

namespace App\Actions\Quotations;

use App\Enums\NotificationEvent;
use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\User;
use App\Services\Estimates\EstimatePresenter;
use App\Services\Leads\LeadPresenter;
use App\Services\Mail\TemplateVariables;
use App\Services\Notifications\RuleEngine;
use Illuminate\Validation\ValidationException;

/**
 * 7.10 status changes after sending (accepted / rejected / expired) and the "Copy WhatsApp message"
 * text (a wa.me link with a short message; never sent automatically).
 */
final class QuotationWorkflow
{
    public function accept(Quotation $quotation, ?User $by = null): Quotation
    {
        $this->guardSent($quotation);
        $quotation->forceFill(['status' => QuotationStatus::Accepted->value, 'accepted_at' => now()])->save();
        $this->note($quotation, "Quotation {$quotation->reference} accepted by the customer.", $by);

        app(RuleEngine::class)->dispatch(NotificationEvent::QuotationAccepted->value, [
            'lead' => $quotation->lead,
            'title' => "Quotation {$quotation->reference} accepted",
            'body' => "{$quotation->lead->name}: ".EstimatePresenter::formatter()->format((int) $quotation->total_pkr),
            'url' => LeadPresenter::url($quotation->lead),
        ]);

        return $quotation;
    }

    public function reject(Quotation $quotation, ?User $by = null): Quotation
    {
        $this->guardSent($quotation);
        $quotation->forceFill(['status' => QuotationStatus::Rejected->value, 'rejected_at' => now()])->save();
        $this->note($quotation, "Quotation {$quotation->reference} rejected by the customer.", $by);

        return $quotation;
    }

    /**
     * `quotations:expire`: sent quotations whose valid_until is before today become expired. Drafts are
     * internal and never expire. Returns how many changed.
     */
    public function expireDue(): int
    {
        $count = 0;
        Quotation::query()->with('lead')
            ->where('status', QuotationStatus::Sent->value)
            ->whereNotNull('valid_until')
            ->whereDate('valid_until', '<', now()->toDateString())
            ->orderBy('id')
            ->each(function (Quotation $quotation) use (&$count): void {
                $quotation->forceFill(['status' => QuotationStatus::Expired->value])->save();
                if ($quotation->lead !== null) {
                    $this->note($quotation, "Quotation {$quotation->reference} expired (valid until {$quotation->valid_until?->format('j M Y')}).", null);
                }
                $count++;
            });

        return $count;
    }

    /** Short customer message for WhatsApp (copied by staff, never auto-sent). */
    public static function whatsappText(Quotation $quotation): string
    {
        $quotation->loadMissing('lead');
        $company = TemplateVariables::company()['name'];
        $total = EstimatePresenter::formatter()->format((int) $quotation->total_pkr);
        $valid = $quotation->valid_until?->format('j M Y');

        return trim("Assalam-o-Alaikum {$quotation->lead->name}, your quotation {$quotation->reference} from {$company} is ready. "
            ."Total: {$total}".($valid !== null ? ", valid until {$valid}" : '').'. '
            .($quotation->lead->email ? 'We have also emailed the PDF to you. ' : 'We can share the PDF here on WhatsApp. ')
            .'Please reply with any questions.');
    }

    public static function whatsappUrl(Quotation $quotation): ?string
    {
        $quotation->loadMissing('lead');
        $base = $quotation->lead->whatsappUrl();

        return $base === null ? null : $base.'?text='.rawurlencode(self::whatsappText($quotation));
    }

    private function guardSent(Quotation $quotation): void
    {
        if ($quotation->status !== QuotationStatus::Sent) {
            throw ValidationException::withMessages(['status' => 'Only a sent quotation can be accepted or rejected.']);
        }
    }

    private function note(Quotation $quotation, string $body, ?User $by): void
    {
        $quotation->loadMissing('lead');
        $quotation->lead?->notes()->create(['type' => 'note', 'user_id' => $by?->getKey(), 'body' => $body, 'occurred_at' => now()]);
    }
}
