<?php

declare(strict_types=1);

namespace App\Actions\Quotations;

use App\Actions\Leads\ChangeLeadStatus;
use App\Enums\LeadStatus;
use App\Enums\QuotationStatus;
use App\Models\EmailLog;
use App\Models\Quotation;
use App\Models\User;
use App\Notifications\QuotationCustomerNotification;
use App\Services\Mail\MailConfigurator;
use App\Services\Quotations\QuotationTotals;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * 7.10 "Send to customer" (send_quotation): regenerates the PDF, emails it (template quotation_customer,
 * sent synchronously; the attempt goes to email_logs and a transport error is shown verbatim), marks the
 * quotation sent and moves the lead to `quoted` when it was at an earlier status (new → contacted →
 * quoted, contacted / site_visit → quoted), through ChangeLeadStatus so history is written.
 * $email = false records a quotation handed over another way (e.g. the WhatsApp text, never auto-sent).
 */
final class SendQuotation
{
    public function __construct(private readonly GenerateQuotationPdf $pdf) {}

    public function handle(Quotation $quotation, ?User $by = null, bool $email = true): Quotation
    {
        if ($by !== null && ! $by->can('send', $quotation)) {
            throw new AuthorizationException('You may not send this quotation.');
        }

        if (! in_array($quotation->status, [QuotationStatus::Draft, QuotationStatus::Sent], true)) {
            throw ValidationException::withMessages(['status' => "A {$quotation->status->getLabel()} quotation cannot be sent."]);
        }

        $quotation->loadMissing('lead');
        $lead = $quotation->lead;
        $to = $lead->email;

        if ($email && blank($to)) {
            throw ValidationException::withMessages(['email' => 'This lead has no email address. Use the WhatsApp text instead, then mark the quotation as sent.']);
        }

        QuotationTotals::recalculate($quotation);
        $path = $this->pdf->handle($quotation);

        if ($email) {
            app(MailConfigurator::class)->apply();
            $error = null;
            try {
                Notification::route('mail', (string) $to)->notifyNow(new QuotationCustomerNotification($quotation, $path));
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }

            EmailLog::query()->create([
                'template_key' => 'quotation_customer',
                'to_address' => (string) $to,
                'subject' => 'Quotation '.$quotation->reference,
                'status' => $error === null ? 'sent' : 'failed',
                'error' => $error,
                'related_type' => $quotation->getMorphClass(),
                'related_id' => $quotation->getKey(),
                'sent_at' => now(),
            ]);

            if ($error !== null) {
                throw ValidationException::withMessages(['email' => $error]);
            }
        }

        $quotation->forceFill(['status' => QuotationStatus::Sent->value, 'sent_at' => now()])->save();

        $lead->notes()->create([
            'type' => 'note',
            'user_id' => $by?->getKey(),
            'body' => $email
                ? "Quotation {$quotation->reference} emailed to the customer (PDF attached)."
                : "Quotation {$quotation->reference} marked as sent (handed over without email).",
            'occurred_at' => now(),
        ]);

        $this->moveLeadToQuoted($quotation, $by);

        return $quotation->refresh();
    }

    private function moveLeadToQuoted(Quotation $quotation, ?User $by): void
    {
        $lead = $quotation->lead->fresh() ?? $quotation->lead;
        $status = app(ChangeLeadStatus::class);
        $note = "Quotation {$quotation->reference} sent";

        if ($lead->status === LeadStatus::New) {
            $lead = $status->handle($lead, LeadStatus::Contacted, $by, $note);
        }

        if (in_array($lead->status, [LeadStatus::Contacted, LeadStatus::SiteVisit], true)) {
            $status->handle($lead, LeadStatus::Quoted, $by, $note);
        }
    }
}
