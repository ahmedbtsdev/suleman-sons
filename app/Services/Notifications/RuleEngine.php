<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Actions\Leads\AssignLead;
use App\Enums\NotificationEvent;
use App\Models\Lead;
use App\Models\NotificationRule;
use App\Models\User;
use App\Notifications\Leads\NewLeadNotification;
use App\Notifications\Leads\RepeatSubmissionNotification;
use App\Notifications\RuleEventNotification;
use App\Services\Leads\LeadPresenter;
use App\Settings\NotificationSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * BACKEND-PLAN 9.4: applies the notification_rules of an event, in sort order.
 *
 *  - A rule matches when every condition it sets matches the context lead (source in, project_type in,
 *    city contains (case-insensitive), status in). A rule without conditions always matches.
 *  - Actions: notify_roles, notify_users, notify_assignee (+ unassigned_notify_roles when nobody is
 *    assigned), notify_emails, include_extra_lead_emails (NotificationSettings), channels (mail, database),
 *    and assign_to_user_id (lead.created only; the first matching rule wins).
 *  - stop_processing ends the evaluation after that rule.
 *  - Recipients of several rules are merged: one notification per user with the union of the channels.
 *  - Only active users are notified. For lead events, role `sales` means sales users with accepts_leads.
 *  - Spam leads never notify anybody.
 *
 * Context keys: lead (Lead), reference (submission reference), source_label, and for the generic events
 * title, body, url.
 */
final class RuleEngine
{
    public const CHANNELS = ['mail', 'database'];

    /**
     * Evaluate + assign + deliver.
     *
     * @param  array<string, mixed>  $context
     */
    public function dispatch(string $event, array $context): RulePlan
    {
        $plan = $this->evaluate($event, $context);
        $lead = $context['lead'] ?? null;

        if ($plan->assignTo !== null && $lead instanceof Lead) {
            $this->applyAssignment($plan, $lead);
            $context['lead'] = $lead->fresh() ?? $lead;
        }

        $this->deliver($plan, $event, $context);

        return $plan;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function evaluate(string $event, array $context): RulePlan
    {
        $plan = new RulePlan;
        $lead = $context['lead'] ?? null;

        if ($lead instanceof Lead && $lead->is_spam) {
            return $plan;
        }

        $rules = NotificationRule::query()->forEvent($event)->get();
        $canAssign = NotificationEvent::tryFrom($event)?->canAssign() ?? false;

        foreach ($rules as $rule) {
            if (! self::matches($rule, $context)) {
                continue;
            }

            $plan->matchedRuleIds[] = (int) $rule->getKey();
            $actions = $rule->actions;
            $channels = self::channels($actions['channels'] ?? null);
            $leadEvent = $lead instanceof Lead;

            foreach ($this->usersWithRoles(self::strings($actions['notify_roles'] ?? []), $leadEvent) as $user) {
                $plan->addUser($user, $channels);
            }

            $ids = array_values(array_filter(array_map('intval', (array) ($actions['notify_users'] ?? []))));
            if ($ids !== []) {
                foreach (User::query()->whereKey($ids)->where('is_active', true)->get() as $user) {
                    $plan->addUser($user, $channels);
                }
            }

            if (($actions['notify_assignee'] ?? false) && $lead instanceof Lead) {
                $assignee = $lead->assigned_to !== null ? User::query()->find($lead->assigned_to) : null;
                if ($assignee !== null && $assignee->is_active) {
                    $plan->addUser($assignee, $channels);
                } else {
                    foreach ($this->usersWithRoles(self::strings($actions['unassigned_notify_roles'] ?? []), true) as $user) {
                        $plan->addUser($user, $channels);
                    }
                }
            }

            if (in_array('mail', $channels, true)) {
                foreach (self::strings($actions['notify_emails'] ?? []) as $email) {
                    $plan->addEmail($email);
                }
                if ($actions['include_extra_lead_emails'] ?? false) {
                    foreach ($this->extraLeadEmails() as $email) {
                        $plan->addEmail($email);
                    }
                }
            }

            $assignId = (int) ($actions['assign_to_user_id'] ?? 0);
            if ($canAssign && $plan->assignTo === null && $assignId > 0 && $lead instanceof Lead && $lead->assigned_to === null) {
                $user = User::query()->whereKey($assignId)->where('is_active', true)->first();
                if ($user !== null) {
                    $plan->assignTo = $user;
                    $plan->assignRuleName = $rule->name;
                }
            }

            if ($rule->stop_processing) {
                break;
            }
        }

        return $plan;
    }

    /** Assigns through AssignLead (history, log and the lead_assigned_staff notification to the assignee). */
    public function applyAssignment(RulePlan $plan, Lead $lead): void
    {
        if ($plan->assignTo === null || $lead->assigned_to !== null) {
            return;
        }

        app(AssignLead::class)->assign($lead, $plan->assignTo, null, 'Rule: '.$plan->assignRuleName);
        Log::channel('leads')->info('lead assigned by rule', ['lead' => $lead->reference, 'to' => $plan->assignTo->getKey()]);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function deliver(RulePlan $plan, string $event, array $context): void
    {
        foreach ($plan->users as ['user' => $user, 'channels' => $channels]) {
            $user->notify($this->notificationFor($event, $context, $channels));
        }

        foreach ($plan->emails as $email) {
            Notification::route('mail', $email)->notify($this->notificationFor($event, $context, ['mail']));
        }
    }

    /**
     * Users an event's active rules would notify regardless of their conditions (the launch checklist's
     * "staff receive lead alerts" check).
     *
     * @return Collection<int, User>
     */
    public function potentialRecipients(string $event): Collection
    {
        $users = new Collection;
        foreach (NotificationRule::query()->forEvent($event)->get() as $rule) {
            $actions = $rule->actions;
            $users = $users->merge($this->usersWithRoles(self::strings($actions['notify_roles'] ?? []), true));
            $ids = array_values(array_filter(array_map('intval', (array) ($actions['notify_users'] ?? []))));
            if ($ids !== []) {
                $users = $users->merge(User::query()->whereKey($ids)->where('is_active', true)->get());
            }
        }

        return $users->unique(fn (User $u): int => (int) $u->getKey())->values();
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function matches(NotificationRule $rule, array $context): bool
    {
        $conditions = array_filter((array) ($rule->conditions ?? []), fn ($v): bool => $v !== null && $v !== '' && $v !== []);
        if ($conditions === []) {
            return true;
        }

        $lead = $context['lead'] ?? null;
        if (! $lead instanceof Lead) {
            return false;
        }

        foreach ($conditions as $key => $expected) {
            $ok = match ($key) {
                'source' => in_array($lead->source->value, self::strings($expected), true),
                'project_type' => in_array(mb_strtolower((string) $lead->project_type), array_map('mb_strtolower', self::strings($expected)), true),
                'status' => in_array($lead->status->value, self::strings($expected), true),
                'city_contains' => str_contains(mb_strtolower((string) $lead->city_location), mb_strtolower(trim((string) $expected))),
                default => false, // an unknown condition never matches silently
            };

            if (! $ok) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $roles
     * @return Collection<int, User>
     */
    private function usersWithRoles(array $roles, bool $leadEvent): Collection
    {
        if ($roles === []) {
            return new Collection;
        }

        $others = array_values(array_diff($roles, ['sales']));
        $withSales = in_array('sales', $roles, true);

        return User::query()
            ->where('is_active', true)
            ->where(function (Builder $q) use ($others, $withSales, $leadEvent): void {
                if ($others !== []) {
                    $q->whereHas('roles', fn (Builder $r) => $r->whereIn('name', $others));
                }
                if ($withSales) {
                    $q->orWhere(fn (Builder $s) => $s
                        ->when($leadEvent, fn (Builder $x) => $x->where('accepts_leads', true))
                        ->whereHas('roles', fn (Builder $r) => $r->where('name', 'sales')));
                }
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  list<string>  $channels
     * @param  array<string, mixed>  $context
     */
    private function notificationFor(string $event, array $context, array $channels): BaseNotification
    {
        $lead = $context['lead'] ?? null;

        if ($lead instanceof Lead && $event === NotificationEvent::LeadCreated->value) {
            return new NewLeadNotification($lead, (string) ($context['reference'] ?? $lead->reference), $channels);
        }

        if ($lead instanceof Lead && $event === NotificationEvent::LeadRepeatSubmission->value) {
            return new RepeatSubmissionNotification($lead, (string) ($context['reference'] ?? $lead->reference), (string) ($context['source_label'] ?? $lead->source->getLabel()), $channels);
        }

        $title = (string) ($context['title'] ?? (NotificationEvent::tryFrom($event)?->getLabel() ?? $event));
        if ($lead instanceof Lead && ! isset($context['title'])) {
            $title .= ': '.$lead->reference;
        }

        return new RuleEventNotification(
            $title,
            (string) ($context['body'] ?? ($lead instanceof Lead ? "{$lead->name} ({$lead->project_type}, {$lead->city_location})" : '')),
            isset($context['url']) ? (string) $context['url'] : ($lead instanceof Lead ? LeadPresenter::url($lead) : null),
            $channels,
        );
    }

    /** @return list<string> */
    private function extraLeadEmails(): array
    {
        try {
            return self::strings((array) app(NotificationSettings::class)->extra_lead_emails);
        } catch (Throwable) {
            return [];
        }
    }

    /** @return list<string> */
    private static function channels(mixed $channels): array
    {
        $list = array_values(array_intersect(self::strings($channels), self::CHANNELS));

        return $list === [] ? self::CHANNELS : $list;
    }

    /** @return list<string> */
    private static function strings(mixed $value): array
    {
        if (is_string($value)) {
            $value = [$value];
        }

        return array_values(array_filter(array_map(
            fn ($v): string => is_scalar($v) ? trim((string) $v) : '',
            is_array($value) ? $value : [],
        ), fn (string $v): bool => $v !== ''));
    }
}
