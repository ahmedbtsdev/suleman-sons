<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Models\Estimate;
use App\Models\Lead;
use App\Services\Estimates\EstimatePresenter;
use App\Services\Leads\LeadPresenter;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use Throwable;

/**
 * Builds the whitelisted variable arrays (9.3) that TemplateRenderer may read. Only what is listed here
 * can ever reach a template; models are never passed to the renderer.
 */
final class TemplateVariables
{
    /** @return array{name: string, phone: string, whatsapp: string, whatsapp_line: string, email: string} */
    public static function company(): array
    {
        try {
            $name = (string) app(GeneralSettings::class)->company_name;
        } catch (Throwable) {
            $name = 'Suleman Sons Contractors & Builders';
        }

        $phone = '';
        $whatsapp = '';
        $email = '';
        try {
            $contact = app(ContactSettings::class);
            $whatsapp = (string) ($contact->whatsapp_number_e164 ?? '');
            foreach ((array) $contact->phones as $row) {
                if (is_array($row) && ($row['show_on_site'] ?? false) && filled($row['number_e164'] ?? null)) {
                    $phone = (string) $row['number_e164'];
                    break;
                }
            }
            foreach ((array) $contact->emails as $row) {
                if (is_array($row) && ($row['show_on_site'] ?? false) && filled($row['address'] ?? null)) {
                    $email = (string) $row['address'];
                    break;
                }
            }
        } catch (Throwable) {
            // Contact settings not migrated: everything stays empty (never invented).
        }

        return [
            'name' => $name !== '' ? $name : 'Suleman Sons Contractors & Builders',
            'phone' => $phone,
            'whatsapp' => $whatsapp,
            'whatsapp_line' => $whatsapp !== '' ? ' or message us on WhatsApp at '.$whatsapp : '',
            'email' => $email,
        ];
    }

    /**
     * lead.* for staff templates (Appendix C). $reference overrides lead.reference with the submission
     * reference (8.5) where the mail is about one submission.
     *
     * @return array<string, string>
     */
    public static function lead(Lead $lead, ?string $reference = null): array
    {
        return [
            'reference' => $reference ?? (string) $lead->reference,
            'name' => (string) $lead->name,
            'phone' => (string) $lead->phone,
            'email' => (string) ($lead->email ?? ''),
            'city' => (string) $lead->city_location,
            'project_type' => (string) $lead->project_type,
            'plot_size' => (string) ($lead->plot_size_text ?? ''),
            'floors' => (string) ($lead->floors_text ?? ''),
            'construction_type' => (string) ($lead->construction_type ?? ''),
            'budget' => (string) ($lead->budget_text ?? ''),
            'start' => (string) ($lead->start_timeframe ?? ''),
            'source' => $lead->source->getLabel(),
            'utm_summary' => LeadPresenter::utmSummary($lead),
            'details' => (string) ($lead->details ?? ''),
            'url' => LeadPresenter::url($lead),
        ];
    }

    /**
     * estimate.* for the customer (estimate_customer): areas only, plus the range when prices may be shown.
     *
     * @return array{reference: string, summary: string, range: string}
     */
    public static function customerEstimate(Estimate $estimate): array
    {
        return [
            'reference' => (string) $estimate->reference,
            'summary' => EstimatePresenter::customerSummary($estimate),
            'range' => EstimatePresenter::showsPrices($estimate) ? (string) EstimatePresenter::customerRange($estimate) : '',
        ];
    }
}
