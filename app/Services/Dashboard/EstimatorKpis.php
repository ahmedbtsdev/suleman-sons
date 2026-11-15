<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\EstimateSource;
use App\Enums\RateVersionStatus;
use App\Enums\TrackingEventType;
use App\Models\Estimate;
use App\Models\EstimateDailyStat;
use App\Models\RateVersion;
use App\Models\TrackingEvent;
use App\Services\Estimator\EstimateStats;
use App\Support\Dashboard\Period;

/**
 * Estimator and tracking KPIs (BACKEND-PLAN 11 EstimatorStatsOverview / TrackingStatsOverview).
 * Counts come from EstimateStats (estimate_daily_stats for days older than 30, live rows after), so they
 * survive estimates:prune-orphans. admin_test estimates are excluded everywhere.
 */
final class EstimatorKpis
{
    /**
     * @return array{estimates: int, linked: int, priced: int, conversion: float|null, avg_min: int|null, avg_max: int|null, median_sqft: int|null, placeholder: bool}
     */
    public function summary(Period $period): array
    {
        $counts = EstimateStats::summary($period->from, $period->to);
        [$sumMin, $sumMax] = $this->internalSums($period);

        return [
            'estimates' => $counts['estimates'],
            'linked' => $counts['linked'],
            'priced' => $counts['priced'],
            'conversion' => $counts['estimates'] === 0 ? null : round($counts['linked'] * 100 / $counts['estimates'], 1),
            'avg_min' => $counts['priced'] === 0 ? null : intdiv($sumMin, $counts['priced']),
            'avg_max' => $counts['priced'] === 0 ? null : intdiv($sumMax, $counts['priced']),
            'median_sqft' => $this->medianCoveredSqft($period),
            'placeholder' => $this->ratesArePlaceholder(),
        ];
    }

    /**
     * Sums of the internal min/max over priced estimates, with the same rolled-up / live split as
     * EstimateStats::summary().
     *
     * @return array{0: int, 1: int}
     */
    private function internalSums(Period $period): array
    {
        $split = EstimateStats::liveFrom();
        $min = 0;
        $max = 0;

        if ($period->from->lt($split)) {
            $row = EstimateDailyStat::query()
                ->whereBetween('stat_date', [$period->from->toDateString(), min($period->to, $split->subDay())->toDateString()])
                ->selectRaw('COALESCE(SUM(sum_internal_min_pkr),0) mn, COALESCE(SUM(sum_internal_max_pkr),0) mx')
                ->toBase()->first();
            $min += (int) ($row->mn ?? 0);
            $max += (int) ($row->mx ?? 0);
        }

        if ($period->to->gte($split)) {
            $row = Estimate::query()
                ->where('source', '!=', EstimateSource::AdminTest->value)
                ->where('priced', true)
                ->whereBetween('created_at', [max($period->from, $split), $period->to])
                ->selectRaw('COALESCE(SUM(internal_total_min_pkr),0) mn, COALESCE(SUM(internal_total_max_pkr),0) mx')
                ->toBase()->first();
            $min += (int) ($row->mn ?? 0);
            $max += (int) ($row->mx ?? 0);
        }

        return [$min, $max];
    }

    /**
     * Median total covered area of the estimates in the period. Only live rows carry per-estimate areas,
     * so pruned days (older than 30 days, unlinked and not emailed) are not part of the median.
     */
    private function medianCoveredSqft(Period $period): ?int
    {
        $values = Estimate::query()
            ->where('source', '!=', EstimateSource::AdminTest->value)
            ->whereBetween('created_at', [$period->from, $period->to])
            ->orderBy('total_covered_sqft')
            ->toBase()
            ->pluck('total_covered_sqft')
            ->map(fn ($v): int => (int) round((float) $v))
            ->values()
            ->all();

        return LeadKpis::median($values);
    }

    /** PLACEHOLDER badge: the active rate version is not client-verified. */
    public function ratesArePlaceholder(): bool
    {
        $active = RateVersion::query()->where('status', RateVersionStatus::Active->value)->orderByDesc('effective_from')->first();

        return $active === null || ! $active->is_verified;
    }

    /**
     * @return array{whatsapp: int, phone: int, started: int, completed: int, completion: float|null, assistant: int}
     */
    public function tracking(Period $period): array
    {
        $counts = TrackingEvent::query()
            ->whereBetween('created_at', [$period->from, $period->to])
            ->whereIn('event', [
                TrackingEventType::WhatsappClick->value, TrackingEventType::PhoneClick->value,
                TrackingEventType::EstimatorStarted->value, TrackingEventType::EstimatorCompleted->value,
                TrackingEventType::AssistantCompleted->value,
            ])
            ->groupBy('event')
            ->selectRaw('event, COUNT(*) c')
            ->toBase()
            ->pluck('c', 'event');

        $started = (int) ($counts[TrackingEventType::EstimatorStarted->value] ?? 0);
        $completed = (int) ($counts[TrackingEventType::EstimatorCompleted->value] ?? 0);

        return [
            'whatsapp' => (int) ($counts[TrackingEventType::WhatsappClick->value] ?? 0),
            'phone' => (int) ($counts[TrackingEventType::PhoneClick->value] ?? 0),
            'started' => $started,
            'completed' => $completed,
            'completion' => $started === 0 ? null : round(min($completed, $started) * 100 / $started, 1),
            'assistant' => (int) ($counts[TrackingEventType::AssistantCompleted->value] ?? 0),
        ];
    }
}
