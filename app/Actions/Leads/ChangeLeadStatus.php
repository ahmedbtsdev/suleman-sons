<?php

declare(strict_types=1);

namespace App\Actions\Leads;

use App\Enums\LeadStatus;
use App\Enums\LostReason;
use App\Enums\NotificationEvent;
use App\Models\Lead;
use App\Models\LeadStatusHistory;
use App\Models\User;
use App\Services\Leads\LeadRouter;
use App\Services\Notifications\RuleEngine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * 8.2 status workflow. Only the allowed transitions pass (others are a ValidationException, a 422 in the
 * UI); lost needs a reason. Every change writes lead_status_history and an activity entry, and sets
 * first_contacted_at (once), site_visit_at, quoted_at and closed_at.
 */
final class ChangeLeadStatus
{
    /**
     * @param  array{lost_reason?: LostReason|string|null, lost_reason_text?: ?string, won_value_pkr?: int|string|null, site_visit_at?: mixed}  $extra
     */
    public function handle(Lead $lead, LeadStatus $to, ?User $by = null, ?string $note = null, array $extra = []): Lead
    {
        $from = $lead->status;

        if ($from === $to) {
            return $lead;
        }

        if (! $from->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => "A lead cannot move from \"{$from->getLabel()}\" to \"{$to->getLabel()}\".",
            ]);
        }

        $lostReason = null;
        if ($to === LeadStatus::Lost) {
            // Filament enum selects hand back the LostReason case, API/array callers the string value.
            $rawReason = $extra['lost_reason'] ?? null;
            $lostReason = $rawReason instanceof LostReason ? $rawReason : LostReason::tryFrom((string) ($rawReason ?? ''));
            if ($lostReason === null) {
                throw ValidationException::withMessages(['lost_reason' => 'Choose why the lead was lost.']);
            }
            if ($lostReason === LostReason::Other && blank($extra['lost_reason_text'] ?? null)) {
                throw ValidationException::withMessages(['lost_reason_text' => 'Describe why the lead was lost.']);
            }
        }

        $result = DB::transaction(function () use ($lead, $from, $to, $by, $note, $extra, $lostReason): Lead {
            $now = now();
            $changes = ['status' => $to->value, 'is_spam' => $to === LeadStatus::Spam];

            if ($from === LeadStatus::New && $lead->first_contacted_at === null) {
                $changes['first_contacted_at'] = $now;
            }
            if ($to === LeadStatus::SiteVisit) {
                $changes['site_visit_at'] = $extra['site_visit_at'] ?? $lead->site_visit_at ?? $now;
            }
            if ($to === LeadStatus::Quoted) {
                $changes['quoted_at'] = $lead->quoted_at ?? $now;
            }
            if ($to->isClosed()) {
                $changes['closed_at'] = $now;
            } elseif ($from->isClosed()) {
                $changes['closed_at'] = null;
            }
            if ($to === LeadStatus::Lost) {
                $changes['lost_reason'] = $lostReason?->value;
                $changes['lost_reason_text'] = $extra['lost_reason_text'] ?? null;
            } elseif ($from === LeadStatus::Lost) {
                $changes['lost_reason'] = null;
                $changes['lost_reason_text'] = null;
            }
            if ($to === LeadStatus::Won && isset($extra['won_value_pkr']) && $extra['won_value_pkr'] !== '') {
                $changes['won_value_pkr'] = (int) $extra['won_value_pkr'];
            }

            $lead->forceFill($changes)->save();

            LeadStatusHistory::query()->create([
                'lead_id' => $lead->getKey(),
                'from_status' => $from->value,
                'to_status' => $to->value,
                'user_id' => $by?->getKey(),
                'note' => $note !== null ? mb_substr($note, 0, 500) : null,
            ]);

            activity('leads')->performedOn($lead)->causedBy($by)->event('status_changed')
                ->withProperties(['from' => $from->value, 'to' => $to->value, 'note' => $note])
                ->log("Status changed from {$from->value} to {$to->value}");

            Log::channel('leads')->info('lead status', ['lead' => $lead->reference, 'from' => $from->value, 'to' => $to->value]);

            return $lead;
        });

        // M10 (9.4): extra recipients from lead.status_changed rules (none seeded).
        app(RuleEngine::class)->dispatch(NotificationEvent::LeadStatusChanged->value, [
            'lead' => $result,
            'title' => "Lead {$result->reference}: {$from->getLabel()} → {$to->getLabel()}",
            'body' => trim("{$result->name} ({$result->project_type}, {$result->city_location}). ".($note ?? '')),
        ]);

        return $result;
    }

    /**
     * 8.8 step 5: "Mark not spam" restores the lead to new and fires the notifications it skipped.
     */
    public function markNotSpam(Lead $lead, ?User $by = null): Lead
    {
        if ($lead->status !== LeadStatus::Spam && ! $lead->is_spam) {
            return $lead;
        }

        $from = $lead->status;

        DB::transaction(function () use ($lead, $from, $by): void {
            $lead->forceFill(['status' => LeadStatus::New->value, 'is_spam' => false, 'spam_score' => 0])->save();
            LeadStatusHistory::query()->create([
                'lead_id' => $lead->getKey(),
                'from_status' => $from->value,
                'to_status' => LeadStatus::New->value,
                'user_id' => $by?->getKey(),
                'note' => 'Marked not spam',
            ]);
            activity('leads')->performedOn($lead)->causedBy($by)->event('not_spam')->log('Marked not spam');
        });

        // Rule assignment, else round robin, happens inside the router (M10, 9.4).
        app(LeadRouter::class)->newLead($lead->fresh() ?? $lead, $lead->reference, $lead->email);

        return $lead;
    }
}
