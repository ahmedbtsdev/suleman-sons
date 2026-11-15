<?php

declare(strict_types=1);

namespace App\Actions\Leads;

use App\Enums\NotificationEvent;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\Leads\LeadAssignedNotification;
use App\Services\Notifications\RuleEngine;
use App\Settings\LeadSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 8.3: manual assignment and round robin. A sales user may only self-assign (5.2 "self-assign only").
 * The new assignee is notified (database + mail) unless they assigned themselves.
 */
final class AssignLead
{
    /**
     * @param  ?string  $byLabel  who assigned it when there is no user (round robin, a notification rule)
     */
    public function assign(Lead $lead, ?User $assignee, ?User $by = null, ?string $byLabel = null): Lead
    {
        if ($by !== null) {
            $this->authorize($lead, $assignee, $by);
        }

        $previous = $lead->assigned_to;
        if ($previous === $assignee?->getKey()) {
            return $lead;
        }

        $lead->forceFill([
            'assigned_to' => $assignee?->getKey(),
            'assigned_at' => $assignee !== null ? now() : null,
        ])->save();

        Log::channel('leads')->info('lead assigned', ['lead' => $lead->reference, 'to' => $assignee?->getKey(), 'by' => $by?->getKey()]);

        if ($assignee !== null && $assignee->getKey() !== $by?->getKey()) {
            $assignee->notify(new LeadAssignedNotification($lead, $by?->name ?? $byLabel ?? 'Round robin'));
        }

        // M10 (9.4): extra recipients from lead.assigned rules (none seeded; the assignee is notified above).
        if ($assignee !== null) {
            app(RuleEngine::class)->dispatch(NotificationEvent::LeadAssigned->value, [
                'lead' => $lead,
                'title' => "Lead {$lead->reference} assigned to {$assignee->name}",
            ]);
        }

        return $lead;
    }

    /**
     * Round robin among active sales users with accepts_leads (8.3). The pointer lives in
     * LeadSettings.last_assigned_user_id and is advanced under a lock on its settings row.
     */
    public function roundRobin(Lead $lead): ?User
    {
        $candidates = User::query()
            ->where('is_active', true)->where('accepts_leads', true)
            ->whereHas('roles', fn ($q) => $q->where('name', 'sales'))
            ->orderBy('id')->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $chosen = DB::transaction(function () use ($candidates): User {
            DB::table('settings')->where('group', 'leads')->where('name', 'last_assigned_user_id')->lockForUpdate()->first();

            $settings = app(LeadSettings::class);
            $settings->refresh();
            $last = $settings->last_assigned_user_id;
            $next = $candidates->first(fn (User $u): bool => $last !== null && $u->getKey() > $last) ?? $candidates->first();

            $settings->last_assigned_user_id = (int) $next->getKey();
            $settings->save();

            return $next;
        });

        $this->assign($lead, $chosen);

        return $chosen;
    }

    public function autoAssignIfConfigured(Lead $lead): void
    {
        try {
            $mode = app(LeadSettings::class)->assignment_mode;
        } catch (Throwable) {
            return;
        }

        if ($mode === 'round_robin' && $lead->assigned_to === null && ! $lead->is_spam) {
            $this->roundRobin($lead);
        }
    }

    private function authorize(Lead $lead, ?User $assignee, User $by): void
    {
        if (! $by->can('assign_lead') || ! $by->can('update', $lead)) {
            throw new AuthorizationException('You may not assign this lead.');
        }

        if (Lead::isRowScoped($by) && $assignee !== null && $assignee->getKey() !== $by->getKey()) {
            throw new AuthorizationException('Sales staff can only assign leads to themselves.');
        }
    }
}
