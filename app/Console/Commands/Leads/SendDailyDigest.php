<?php

declare(strict_types=1);

namespace App\Console\Commands\Leads;

use App\Enums\LeadStatus;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\Leads\DailyDigestNotification;
use App\Settings\NotificationSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** 9.1 daily digest (NotificationSettings.daily_digest_*): counts and overdue follow-ups to the chosen roles. */
class SendDailyDigest extends Command
{
    protected $signature = 'leads:daily-digest {--force : Send even when the digest is disabled}';

    protected $description = 'Email the daily lead summary to the digest recipients.';

    public function handle(): int
    {
        try {
            $settings = app(NotificationSettings::class);
            $enabled = $settings->daily_digest_enabled;
            $roles = array_values((array) $settings->digest_recipients_roles) ?: ['admin'];
        } catch (Throwable) {
            $enabled = true;
            $roles = ['admin'];
        }

        if (! $enabled && ! $this->option('force')) {
            $this->info('Daily digest is disabled.');

            return self::SUCCESS;
        }

        $since = now()->subDay();
        $overdue = FollowUp::query()->with(['lead', 'assignee'])->where('status', 'pending')->where('due_at', '<', now())
            ->orderBy('due_at')->limit(50)->get();

        $counts = [
            'new_leads' => Lead::query()->where('is_spam', false)->where('created_at', '>=', $since)->count(),
            'followups_due' => FollowUp::query()->where('status', 'pending')
                ->whereBetween('due_at', [now()->startOfDay(), now()->endOfDay()])->count(),
            'overdue' => FollowUp::query()->where('status', 'pending')->where('due_at', '<', now())->count(),
            'won' => Lead::query()->where('status', LeadStatus::Won->value)->where('closed_at', '>=', $since)->count(),
        ];

        $lines = $overdue->map(fn (FollowUp $f): string => sprintf(
            '%s · %s · due %s · %s',
            $f->lead?->reference ?? '?',
            $f->lead?->name ?? '?',
            $f->due_at?->format('d M H:i'),
            $f->assignee?->name ?? 'Unassigned',
        ))->all();

        $recipients = User::query()->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $roles))->get();

        Notification::send($recipients, new DailyDigestNotification($counts, $lines));

        $this->info("Digest sent to {$recipients->count()} user(s).");

        return self::SUCCESS;
    }
}
