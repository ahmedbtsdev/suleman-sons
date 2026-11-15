<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\MediaAsset;
use App\Models\NotFoundLog;
use App\Models\SeoMeta;
use App\Settings\SeoSettings;
use App\Support\Dashboard\Period;
use Throwable;

/**
 * BACKEND-PLAN 11 SeoHealthWidget: average SEO score (SeoAuditor, 10.8) · images missing alt · 404s
 * (open paths seen in the period, top 5 by hits) · records set to noindex. Aggregate SQL only.
 */
final class SeoHealth
{
    /**
     * @return array{avg_score: int|null, audited: int, missing_alt: int, not_found: int, not_found_top: list<array{path: string, hits: int}>, noindex: int, indexing_allowed: bool}
     */
    public function summary(Period $period): array
    {
        $score = SeoMeta::query()->whereNotNull('seo_score')
            ->selectRaw('AVG(seo_score) a, COUNT(*) n')->toBase()->first();

        $open = NotFoundLog::query()
            ->where('is_ignored', false)
            ->whereNull('redirect_id')
            ->whereBetween('last_seen_at', [$period->from, $period->to]);

        $top = (clone $open)->orderByDesc('hits')->orderByDesc('last_seen_at')->limit(5)->get(['path', 'hits'])
            ->map(fn (NotFoundLog $row): array => ['path' => (string) $row->path, 'hits' => (int) $row->hits])
            ->values()->all();

        return [
            'avg_score' => $score?->a === null ? null : (int) round((float) $score->a),
            'audited' => (int) ($score->n ?? 0),
            'missing_alt' => MediaAsset::query()->missingAlt()->count(),
            'not_found' => $open->count(),
            'not_found_top' => $top,
            'noindex' => SeoMeta::query()->where('robots_index', false)->count(),
            'indexing_allowed' => self::indexingAllowed(),
        ];
    }

    private static function indexingAllowed(): bool
    {
        try {
            return app(SeoSettings::class)->allow_indexing;
        } catch (Throwable) {
            return false;
        }
    }
}
