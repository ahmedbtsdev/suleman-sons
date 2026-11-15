<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\LeadStatus;
use App\Models\User;
use App\Support\Dashboard\Period;

/**
 * BACKEND-PLAN 11 FunnelWidget: new → contacted → site_visit → quoted → won for the cohort of leads
 * created in the period, from lead_status_history.
 *
 * A lead counts at a stage when it reached that stage or a later one (a history row to that status or
 * a later funnel status, or its current status), so the bars never increase from left to right. A lead
 * that went contacted → won therefore also counts as site visit and quoted. Same exclusions and row
 * scope as LeadKpis (spam, merged, sales see assigned + unassigned only). One aggregate query.
 */
final class LeadFunnel
{
    /** @var list<LeadStatus> */
    public const STAGES = [LeadStatus::New, LeadStatus::Contacted, LeadStatus::SiteVisit, LeadStatus::Quoted, LeadStatus::Won];

    public function __construct(private readonly ?User $user) {}

    /**
     * @return list<array{status: string, label: string, count: int, pct: float|null}> pct = share of the cohort
     */
    public function stages(Period $period): array
    {
        $selects = ['COUNT(*) AS s0'];
        $bindings = [];

        foreach (self::STAGES as $i => $stage) {
            if ($i === 0) {
                continue;
            }
            $reached = array_map(fn (LeadStatus $s): string => $s->value, array_slice(self::STAGES, $i));
            $marks = implode(',', array_fill(0, count($reached), '?'));
            $selects[] = "COALESCE(SUM(leads.status IN ({$marks}) OR EXISTS (SELECT 1 FROM lead_status_history h WHERE h.lead_id = leads.id AND h.to_status IN ({$marks}))), 0) AS s{$i}";
            array_push($bindings, ...$reached, ...$reached);
        }

        $row = (new LeadKpis($this->user))->base()
            ->whereBetween('leads.created_at', [$period->from, $period->to])
            ->selectRaw(implode(', ', $selects), $bindings)
            ->toBase()
            ->first();

        $total = (int) ($row->s0 ?? 0);
        $out = [];
        foreach (self::STAGES as $i => $stage) {
            $count = (int) ($row->{"s{$i}"} ?? 0);
            $out[] = [
                'status' => $stage->value,
                'label' => $stage->getLabel(),
                'count' => $count,
                'pct' => $total === 0 ? null : round($count * 100 / $total, 1),
            ];
        }

        return $out;
    }
}
