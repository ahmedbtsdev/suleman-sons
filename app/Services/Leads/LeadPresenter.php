<?php

declare(strict_types=1);

namespace App\Services\Leads;

use App\Estimator\MoneyFormatter;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Estimate;
use App\Models\Lead;
use Throwable;

/**
 * Shared text for staff mail / notifications (Appendix C variables lead.*, estimate.summary, lead.url).
 * Staff mails go only to admin/sales roles, who may see PII unmasked (5.2).
 */
final class LeadPresenter
{
    public static function url(Lead $lead): string
    {
        try {
            return LeadResource::getUrl('view', ['record' => $lead], panel: 'admin');
        } catch (Throwable) {
            return url(config('ss.admin_path', 'admin').'/leads/'.$lead->getKey());
        }
    }

    public static function utmSummary(Lead $lead): string
    {
        $parts = array_filter([
            $lead->utm_source ? 'utm_source='.$lead->utm_source : null,
            $lead->utm_medium ? 'utm_medium='.$lead->utm_medium : null,
            $lead->utm_campaign ? 'utm_campaign='.$lead->utm_campaign : null,
        ]);

        return $parts === [] ? '' : '('.implode(', ', $parts).')';
    }

    public static function estimateSummary(?Estimate $estimate): string
    {
        if ($estimate === null) {
            return '';
        }

        $package = $estimate->package?->getTranslation('name', 'en', true) ?? 'Estimate';
        $line = sprintf(
            'Estimate %s: %s, %s sq ft covered on %s floor(s)',
            $estimate->reference,
            $package,
            rtrim(rtrim((string) $estimate->total_covered_sqft, '0'), '.'),
            (string) $estimate->floors,
        );

        if ($estimate->priced && $estimate->internal_total_min_pkr !== null && $estimate->internal_total_max_pkr !== null) {
            $line .= ', internal range '.self::money($estimate->internal_total_min_pkr).' – '.self::money($estimate->internal_total_max_pkr);
            if ($estimate->rateVersion?->is_verified === false) {
                $line .= ' (PLACEHOLDER rates, not client-verified)';
            }
        } elseif (! $estimate->priced) {
            $line .= ', not auto-priced ('.(string) $estimate->unpriced_reason.')';
        }

        return $line.'.';
    }

    public static function money(int $pkr): string
    {
        return (new MoneyFormatter('lakh'))->format($pkr);
    }
}
