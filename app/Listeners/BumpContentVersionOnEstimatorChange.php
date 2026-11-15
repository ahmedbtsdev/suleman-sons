<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\Estimator\EstimatorConfigChanged;
use App\Services\Content\ContentVersion;

/**
 * 12.3: rate version activation/verification and every estimator config change bump the public
 * content version, so the cached GET /api/v1/estimator/config (and /site) keys become unreachable.
 */
final class BumpContentVersionOnEstimatorChange
{
    public function handle(EstimatorConfigChanged $event): void
    {
        ContentVersion::bump();
    }
}
