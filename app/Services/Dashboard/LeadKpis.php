<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;
use App\Support\Dashboard\Period;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lead KPIs for the dashboard (BACKEND-PLAN 11). Aggregate SQL only.
 * Every KPI excludes spam and merged leads (leads have no admin_test source; soft-deleted rows are
 * excluded by the model). Sales users only count the leads they can see (5.2 step 4).
 */
final class LeadKpis
{
    public function __construct(private readonly ?User $user) {}

    /** @return Builder<Lead> */
    public function base(): Builder
    {
        return Lead::query()
            ->visibleTo($this->user)
            ->where('is_spam', false)
            ->where('status', '!=', LeadStatus::Spam->value)
            ->whereNull('merged_into_id');
    }

    public function newLeads(Period $period): int
    {
        return $this->base()->whereBetween('created_at', [$period->from, $period->to])->count();
    }

    public function openLeads(): int
    {
        return $this->base()->whereIn('status', LeadStatus::openValues())->count();
    }

    /** won / (won + lost) for leads closed in the period, in percent (null when nothing closed). */
    public function conversionRate(Period $period): ?float
    {
        $row = $this->base()
            ->whereBetween('closed_at', [$period->from, $period->to])
            ->selectRaw('SUM(status = ?) won, SUM(status = ?) lost', [LeadStatus::Won->value, LeadStatus::Lost->value])
            ->toBase()
            ->first();

        $won = (int) ($row->won ?? 0);
        $lost = (int) ($row->lost ?? 0);

        return ($won + $lost) === 0 ? null : round($won * 100 / ($won + $lost), 1);
    }

    /** Median of (first_contacted_at − created_at) in seconds, for leads created in the period. */
    public function medianFirstResponseSeconds(Period $period): ?int
    {
        $values = $this->base()
            ->whereBetween('created_at', [$period->from, $period->to])
            ->whereNotNull('first_contacted_at')
            ->selectRaw('TIMESTAMPDIFF(SECOND, created_at, first_contacted_at) s')
            ->orderBy('s')
            ->toBase()
            ->pluck('s')
            ->map(fn ($s): int => max(0, (int) $s))
            ->values()
            ->all();

        return self::median($values);
    }

    /** Sum of won_value_pkr for leads won in the period. */
    public function wonValue(Period $period): int
    {
        return (int) $this->base()
            ->where('status', LeadStatus::Won->value)
            ->whereBetween('closed_at', [$period->from, $period->to])
            ->sum('won_value_pkr');
    }

    /** @return array<string, int> open status value => count (in enum order) */
    public function openByStatus(): array
    {
        $counts = $this->base()
            ->whereIn('status', LeadStatus::openValues())
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) c')
            ->toBase()
            ->pluck('c', 'status');

        $out = [];
        foreach (LeadStatus::openValues() as $status) {
            $out[$status] = (int) ($counts[$status] ?? 0);
        }

        return $out;
    }

    /** @return array<string, int> source value => count for leads created in the period (only sources with leads) */
    public function bySource(Period $period): array
    {
        $counts = $this->base()
            ->whereBetween('created_at', [$period->from, $period->to])
            ->groupBy('source')
            ->selectRaw('source, COUNT(*) c')
            ->toBase()
            ->pluck('c', 'source');

        $out = [];
        foreach (LeadSource::cases() as $source) {
            if (isset($counts[$source->value])) {
                $out[$source->value] = (int) $counts[$source->value];
            }
        }

        return $out;
    }

    /**
     * Leads per bucket (period->bucket()), split by source.
     *
     * @return array{buckets: list<string>, series: array<string, list<int>>}
     */
    public function overTime(Period $period): array
    {
        $bucket = $period->bucket();
        $expr = match ($bucket) {
            'week' => "DATE_FORMAT(created_at, '%x-W%v')",
            'month' => "DATE_FORMAT(created_at, '%Y-%m')",
            default => 'DATE(created_at)',
        };

        $rows = $this->base()
            ->whereBetween('created_at', [$period->from, $period->to])
            ->groupByRaw("{$expr}, source")
            ->selectRaw("{$expr} b, source, COUNT(*) c")
            ->toBase()
            ->get();

        $buckets = $period->bucketKeys();
        $index = array_flip($buckets);
        $series = [];

        foreach ($rows as $row) {
            $key = (string) $row->b;
            if (! isset($index[$key])) {
                continue;
            }
            $series[(string) $row->source] ??= array_fill(0, count($buckets), 0);
            $series[(string) $row->source][$index[$key]] += (int) $row->c;
        }

        return ['buckets' => $buckets, 'series' => $series];
    }

    /** @return list<int> new leads per day of the period (sparkline) */
    public function dailyNew(Period $period): array
    {
        $counts = $this->base()
            ->whereBetween('created_at', [$period->from, $period->to])
            ->groupByRaw('DATE(created_at)')
            ->selectRaw('DATE(created_at) d, COUNT(*) c')
            ->toBase()
            ->pluck('c', 'd');

        $out = [];
        for ($day = $period->from->startOfDay(); $day->lte($period->to); $day = $day->addDay()) {
            $out[] = (int) ($counts[$day->toDateString()] ?? 0);
        }

        return $out;
    }

    /** @param list<int> $sorted ascending values */
    public static function median(array $sorted): ?int
    {
        $n = count($sorted);
        if ($n === 0) {
            return null;
        }

        $mid = intdiv($n, 2);

        return $n % 2 === 1 ? $sorted[$mid] : intdiv($sorted[$mid - 1] + $sorted[$mid], 2);
    }

    public static function humanDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return '–';
        }

        $base = CarbonImmutable::createFromTimestamp(0);

        return $base->diffForHumans($base->addSeconds($seconds), ['syntax' => CarbonImmutable::DIFF_ABSOLUTE, 'parts' => 2, 'short' => true]);
    }
}
