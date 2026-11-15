<?php

declare(strict_types=1);

namespace App\Support;

use App\Settings\EstimatorSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * 7.9: prices are public only when "Show prices" is on AND an active rate version is client-verified.
 * (Track B's estimator API applies the same rule server-side; this flag only feeds SS_CONFIG.)
 */
final class PricesVisibility
{
    public static function visible(): bool
    {
        try {
            if (! app(EstimatorSettings::class)->show_prices || ! Schema::hasTable('rate_versions')) {
                return false;
            }

            return DB::table('rate_versions')
                ->where('status', 'active')
                ->where('is_verified', true)
                ->where('effective_from', '<=', now()->toDateString())
                ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', now()->toDateString()))
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }
}
