<?php

declare(strict_types=1);

namespace App\Support\Dashboard;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Dashboard period (BACKEND-PLAN 11): Today · 7 days · 30 days · 90 days · This year · Custom.
 * Every widget reads it from the dashboard filter form. Times are in the app timezone (Asia/Karachi).
 */
final class Period
{
    public const OPTIONS = [
        'today' => 'Today',
        '7d' => 'Last 7 days',
        '30d' => 'Last 30 days',
        '90d' => 'Last 90 days',
        'year' => 'This year',
        'custom' => 'Custom',
    ];

    public const DEFAULT = '30d';

    private function __construct(
        public readonly string $preset,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
    ) {}

    /** @param array<string, mixed>|null $filters the dashboard filter form state */
    public static function fromFilters(?array $filters, ?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now((string) config('app.timezone'));
        $preset = (string) ($filters['period'] ?? self::DEFAULT);
        $today = $now->startOfDay();

        [$from, $to] = match ($preset) {
            'today' => [$today, $now->endOfDay()],
            '7d' => [$today->subDays(6), $now->endOfDay()],
            '90d' => [$today->subDays(89), $now->endOfDay()],
            'year' => [$now->startOfYear(), $now->endOfDay()],
            'custom' => self::custom($filters ?? [], $today->subDays(29), $now->endOfDay()),
            default => [$today->subDays(29), $now->endOfDay()],
        };

        if (! array_key_exists($preset, self::OPTIONS)) {
            $preset = self::DEFAULT;
        }

        return new self($preset, $from, $to);
    }

    /** The period of the same length just before this one (trend comparison). */
    public function previous(): self
    {
        $seconds = $this->to->getTimestamp() - $this->from->getTimestamp() + 1;
        $to = $this->from->subSecond();

        return new self($this->preset, $to->subSeconds($seconds - 1)->startOfDay(), $to);
    }

    public function days(): int
    {
        return (int) $this->from->startOfDay()->diffInDays($this->to->startOfDay()) + 1;
    }

    /** Auto bucket for time series: day up to 31 days, week up to ~6 months, then month. */
    public function bucket(): string
    {
        $days = $this->days();

        return $days <= 31 ? 'day' : ($days <= 190 ? 'week' : 'month');
    }

    /**
     * The bucket keys of the period, in order (Y-m-d, o-\WW, Y-m).
     *
     * @return list<string>
     */
    public function bucketKeys(): array
    {
        $keys = [];
        $cursor = $this->from->startOfDay();

        while ($cursor->lte($this->to)) {
            $keys[] = self::bucketKey($cursor, $this->bucket());
            $cursor = $cursor->addDay();
        }

        return array_values(array_unique($keys));
    }

    public static function bucketKey(CarbonImmutable $date, string $bucket): string
    {
        return match ($bucket) {
            'week' => $date->format('o-\WW'),
            'month' => $date->format('Y-m'),
            default => $date->format('Y-m-d'),
        };
    }

    /** Cache key part: the preset plus the resolved dates (custom ranges differ). */
    public function key(): string
    {
        return $this->preset.':'.$this->from->format('Ymd').'-'.$this->to->format('Ymd');
    }

    public function label(): string
    {
        return $this->preset === 'custom'
            ? $this->from->format('d M Y').' – '.$this->to->format('d M Y')
            : self::OPTIONS[$this->preset];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private static function custom(array $filters, CarbonImmutable $defaultFrom, CarbonImmutable $defaultTo): array
    {
        $tz = (string) config('app.timezone');

        try {
            $from = filled($filters['from'] ?? null) ? CarbonImmutable::parse((string) $filters['from'], $tz)->startOfDay() : $defaultFrom;
            $to = filled($filters['to'] ?? null) ? CarbonImmutable::parse((string) $filters['to'], $tz)->endOfDay() : $defaultTo;
        } catch (Throwable) {
            return [$defaultFrom, $defaultTo];
        }

        return $from->lte($to) ? [$from, $to] : [$to->startOfDay(), $from->endOfDay()];
    }
}
