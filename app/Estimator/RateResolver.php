<?php

declare(strict_types=1);

namespace App\Estimator;

use App\Enums\RateVersionStatus;
use App\Models\RateVersion;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Step 3 (BACKEND-PLAN 7.5): the rate version in force on a date (Asia/Karachi).
 *
 *   status = 'active' AND effective_from <= date AND (effective_to IS NULL OR effective_to >= date)
 *   ORDER BY effective_from DESC LIMIT 1
 *
 * Drafts and archived versions are never resolved by date; the admin test calculator selects a draft
 * explicitly by id instead.
 */
final class RateResolver
{
    public const TIMEZONE = 'Asia/Karachi';

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    public function for(?CarbonInterface $date = null): ?RateVersion
    {
        $day = ($date ?? self::today())->copy()->setTimezone(self::TIMEZONE)->toDateString();

        return RateVersion::query()
            ->where('status', RateVersionStatus::Active->value)
            ->whereDate('effective_from', '<=', $day)
            ->where(function ($query) use ($day): void {
                $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $day);
            })
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
    }
}
