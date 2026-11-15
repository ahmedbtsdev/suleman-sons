<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\LeadStatus;
use App\Models\EmailLog;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\LeadSubmission;
use App\Models\Quotation;
use App\Models\TrackingEvent;
use App\Settings\LeadSettings;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * 8.9 data retention: lost and spam leads older than the retention period lose their personal data.
 *
 * Retention: `--months`, else LeadSettings.retention_months_lost, else config ss.retention.lost_months
 * (LEAD_RETENTION_MONTHS_LOST); none set = keep everything (the command does nothing).
 *
 * Per lead (status lost/spam, created and closed before the cutoff, not anonymized yet, soft-deleted too):
 * name, phone, city/location → "[removed]"; phone_e164 → ""; email, details, referrer, landing page,
 * gclid/fbclid, user agent and IP hash → null; drawings (attachments) deleted; every submission's payload
 * replaced by {"anonymized": true} (answers, user agent, IP hash nulled); the linked estimates' IP hash and
 * user agent nulled; the lead's tracking events lose IP hash, user agent and session id; email-log recipients of the lead / its estimates / quotations → "[removed]".
 * The reference, status, dates, source, UTM and amounts stay, so reports and KPIs are unchanged.
 * Each lead gets an activity entry (`leads`, event `anonymized`, no personal data) plus one summary entry.
 */
class AnonymizeOldLeads extends Command
{
    public const REMOVED = '[removed]';

    protected $signature = 'leads:anonymize-old
        {--months= : Override the retention period (months)}
        {--dry-run : List what would be anonymized, change nothing}';

    protected $description = 'Remove personal data from lost/spam leads older than the retention period (8.9).';

    public static function retentionMonths(): ?int
    {
        try {
            $months = app(LeadSettings::class)->retention_months_lost;
        } catch (Throwable) {
            $months = null;
        }
        $months ??= config('ss.retention.lost_months');

        return is_numeric($months) && (int) $months > 0 ? (int) $months : null;
    }

    /** @return Builder<Lead> */
    public static function candidates(int $months): Builder
    {
        $cutoff = now()->subMonths($months);

        return Lead::withTrashed()
            ->whereIn('status', [LeadStatus::Lost->value, LeadStatus::Spam->value])
            ->whereNull('anonymized_at')
            ->where('created_at', '<', $cutoff)
            ->where(fn (Builder $q) => $q->whereNull('closed_at')->orWhere('closed_at', '<', $cutoff));
    }

    public function handle(): int
    {
        $option = $this->option('months');
        $months = $option !== null && $option !== '' ? (int) $option : self::retentionMonths();
        if ($months === null || $months < 1) {
            $this->info('No retention period set (Lead settings → retention for lost leads): nothing to do.');

            return self::SUCCESS;
        }

        $dry = (bool) $this->option('dry-run');
        $query = self::candidates($months);

        if ($dry) {
            $refs = (clone $query)->orderBy('id')->pluck('reference');
            $this->info("Dry run: {$refs->count()} lead(s) older than {$months} month(s) would be anonymized.");
            foreach ($refs as $ref) {
                $this->line(' - '.$ref);
            }

            return self::SUCCESS;
        }

        $refs = [];
        $query->chunkById(100, function ($leads) use (&$refs, $months): void {
            foreach ($leads as $lead) {
                /** @var Lead $lead */
                $this->anonymize($lead, $months);
                $refs[] = $lead->reference;
            }
        });

        activity('leads')
            ->event('anonymized')
            ->withProperties(['count' => count($refs), 'retention_months' => $months, 'references' => $refs])
            ->log('Old lost/spam leads anonymized');

        $this->info('Anonymized '.count($refs)." lead(s) older than {$months} month(s).");

        return self::SUCCESS;
    }

    private function anonymize(Lead $lead, int $months): void
    {
        DB::transaction(function () use ($lead): void {
            $lead->forceFill([
                'name' => self::REMOVED,
                'phone' => self::REMOVED,
                'phone_e164' => '',
                'email' => null,
                'city_location' => self::REMOVED,
                'details' => null,
                'referrer' => null,
                'landing_page' => null,
                'gclid' => null,
                'fbclid' => null,
                'user_agent' => null,
                'ip_hash' => null,
                'anonymized_at' => now(),
            ])->saveQuietly();

            LeadSubmission::query()->where('lead_id', $lead->getKey())->update([
                'payload' => json_encode(['anonymized' => true]),
                'assistant_answers' => null,
                'ip_hash' => null,
                'user_agent' => null,
            ]);

            TrackingEvent::query()->where('lead_id', $lead->getKey())->update(['ip_hash' => null, 'user_agent' => null, 'session_id' => null]);

            $estimateIds = Estimate::query()->where('lead_id', $lead->getKey())->pluck('id');
            Estimate::query()->whereKey($estimateIds)->update(['ip_hash' => null, 'user_agent' => null]);
            $quotationIds = Quotation::withTrashed()->where('lead_id', $lead->getKey())->pluck('id');

            EmailLog::query()
                ->where(function (Builder $q) use ($lead, $estimateIds, $quotationIds): void {
                    $q->where(fn (Builder $w) => $w->where('related_type', $lead->getMorphClass())->where('related_id', $lead->getKey()))
                        ->orWhere(fn (Builder $w) => $w->where('related_type', (new Estimate)->getMorphClass())->whereIn('related_id', $estimateIds))
                        ->orWhere(fn (Builder $w) => $w->where('related_type', (new Quotation)->getMorphClass())->whereIn('related_id', $quotationIds));
                })
                ->update(['to_address' => self::REMOVED]);
        });

        // Attachments live on the private disk (8.4); deleted outside the transaction (files are not transactional).
        $lead->clearMediaCollection(Lead::DRAWINGS);

        activity('leads')
            ->performedOn($lead)
            ->event('anonymized')
            ->withProperties(['retention_months' => $months, 'status' => $lead->status->value])
            ->log('Lead anonymized (data retention)');
    }
}
