<?php

declare(strict_types=1);

namespace App\Services\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Settings\LeadSettings;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * 8.5: an open lead (not won/lost/spam) with the same phone_e164 or lowercased email, created or
 * updated within LeadSettings.duplicate_window_days (default 30). A closed lead with the same phone
 * makes the new lead a "returning customer" (previous_lead_id).
 */
final class DuplicateDetector
{
    public function findOpen(string $phoneE164, ?string $email): ?Lead
    {
        $since = now()->subDays($this->windowDays());
        $email = $email !== null && $email !== '' ? mb_strtolower($email) : null;

        return Lead::query()
            ->whereIn('status', array_values(array_diff(LeadStatus::openValues(), [LeadStatus::Spam->value])))
            ->where('is_spam', false)
            ->whereNull('merged_into_id')
            ->where(fn (Builder $q) => $q->where('created_at', '>=', $since)->orWhere('updated_at', '>=', $since))
            ->where(function (Builder $q) use ($phoneE164, $email): void {
                $q->where('phone_e164', $phoneE164);
                if ($email !== null) {
                    $q->orWhere('email', $email);
                }
            })
            ->orderByDesc('created_at')
            ->first();
    }

    public function findClosedByPhone(string $phoneE164): ?Lead
    {
        return Lead::query()
            ->where('phone_e164', $phoneE164)
            ->whereIn('status', [LeadStatus::Won->value, LeadStatus::Lost->value])
            ->orderByDesc('created_at')
            ->first();
    }

    private function windowDays(): int
    {
        try {
            return max(1, app(LeadSettings::class)->duplicate_window_days);
        } catch (Throwable) {
            return 30;
        }
    }
}
