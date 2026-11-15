<?php

declare(strict_types=1);

namespace App\Console\Commands\Leads;

use App\Enums\FollowUpType;
use App\Enums\NotificationEvent;
use App\Models\FollowUp;
use App\Notifications\Leads\FollowUpReminderNotification;
use App\Services\Notifications\RuleEngine;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 8.4: every 15 minutes, pending follow-ups due within the next 15 minutes (or overdue) whose reminder
 * was not sent yet notify their assignee once (database + email). reminder_sent_at is claimed with a
 * conditional update, so overlapping runs never send twice.
 */
class SendFollowUpReminders extends Command
{
    protected $signature = 'leads:send-followup-reminders';

    protected $description = 'Notify assignees about follow-ups that are due (once per follow-up).';

    public function handle(): int
    {
        $sent = 0;

        FollowUp::query()
            ->with(['lead', 'assignee'])
            ->where('status', 'pending')
            ->whereNull('reminder_sent_at')
            ->whereNotNull('assigned_to')
            ->where('due_at', '<=', now()->addMinutes(15))
            ->orderBy('id')
            ->chunkById(100, function ($followUps) use (&$sent): void {
                foreach ($followUps as $followUp) {
                    /** @var FollowUp $followUp */
                    if ($followUp->assignee === null || ! $followUp->assignee->is_active || $followUp->lead === null) {
                        continue;
                    }

                    $claimed = DB::table('follow_ups')->where('id', $followUp->getKey())->whereNull('reminder_sent_at')
                        ->update(['reminder_sent_at' => now()]);
                    if ($claimed === 0) {
                        continue;
                    }

                    $followUp->assignee->notify(new FollowUpReminderNotification($followUp));
                    $sent++;

                    // M10 (9.4): extra recipients from followup.due rules (none seeded).
                    app(RuleEngine::class)->dispatch(NotificationEvent::FollowUpDue->value, [
                        'lead' => $followUp->lead,
                        'title' => "Follow-up due: {$followUp->lead->name}",
                        'body' => (FollowUpType::tryFrom((string) $followUp->getRawOriginal('type'))?->getLabel() ?? 'Follow-up').': '.($followUp->note ?? ''),
                    ]);
                }
            });

        $this->info("Sent {$sent} follow-up reminder(s).");

        return self::SUCCESS;
    }
}
