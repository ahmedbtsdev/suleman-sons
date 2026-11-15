<?php

declare(strict_types=1);

namespace App\Services\Leads;

use App\Models\Lead;
use Carbon\CarbonInterface;

/**
 * 8.4 LeadTimeline: notes merged with status history, submissions, estimates and follow-ups, newest
 * first. Quotations joined in M9 (emails appear as the system notes written when they are sent).
 */
final class LeadTimeline
{
    /**
     * @return list<array{at: ?CarbonInterface, kind: string, color: string, title: string, body: ?string, by: ?string}>
     */
    public static function for(Lead $lead): array
    {
        $lead->loadMissing(['notes.user', 'statusHistory.user', 'submissions', 'estimates.package', 'followUps.assignee', 'quotations.creator']);
        $items = [];

        foreach ($lead->notes as $note) {
            $items[] = ['at' => $note->occurred_at, 'kind' => 'note', 'color' => $note->user_id === null ? 'gray' : 'primary',
                'title' => $note->type->getLabel(), 'body' => $note->body, 'by' => $note->user?->name ?? 'System'];
        }

        foreach ($lead->statusHistory as $h) {
            $items[] = ['at' => $h->created_at, 'kind' => 'status', 'color' => $h->to_status->getColor(),
                'title' => 'Status: '.($h->from_status?->getLabel() ?? '—').' → '.$h->to_status->getLabel(),
                'body' => $h->note, 'by' => $h->user?->name];
        }

        foreach ($lead->submissions as $s) {
            $flags = array_filter([
                $s->honeypot_tripped ? 'honeypot' : null,
                $s->too_fast ? 'too fast' : null,
                $s->captcha_passed === false ? 'captcha failed' : null,
            ]);
            $items[] = ['at' => $s->created_at, 'kind' => 'submission', 'color' => $flags === [] ? 'info' : 'danger',
                'title' => ucfirst($s->form).' submission '.$s->reference.($flags !== [] ? ' ('.implode(', ', $flags).')' : ''),
                'body' => null, 'by' => null];
        }

        foreach ($lead->estimates as $e) {
            $items[] = ['at' => $e->created_at, 'kind' => 'estimate', 'color' => 'warning',
                'title' => 'Estimate '.$e->reference, 'body' => LeadPresenter::estimateSummary($e), 'by' => null];
        }

        foreach ($lead->followUps as $f) {
            $items[] = ['at' => $f->created_at, 'kind' => 'followup', 'color' => $f->isOverdue() ? 'danger' : 'gray',
                'title' => 'Follow-up ('.$f->type->getLabel().') due '.$f->due_at?->format('d M Y H:i').' · '.$f->status->getLabel(),
                'body' => trim(($f->note ?? '').($f->outcome_note ? ' → '.$f->outcome_note : '')) ?: null,
                'by' => $f->assignee?->name];
        }

        // Track G (M9): quotations (the email itself appears as the system note written when it is sent).
        foreach ($lead->quotations as $q) {
            $items[] = ['at' => $q->created_at, 'kind' => 'quotation', 'color' => $q->status->getColor(),
                'title' => 'Quotation '.$q->reference.' · '.$q->status->getLabel(),
                'body' => 'Total '.self::money((int) $q->total_pkr).($q->valid_until ? ', valid until '.$q->valid_until->format('d M Y') : ''),
                'by' => $q->creator?->name];
        }

        usort($items, fn (array $a, array $b): int => ($b['at']?->getTimestamp() ?? 0) <=> ($a['at']?->getTimestamp() ?? 0));

        return $items;
    }

    private static function money(int $pkr): string
    {
        return LeadPresenter::money($pkr);
    }
}
