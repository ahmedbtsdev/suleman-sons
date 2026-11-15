<?php

declare(strict_types=1);

namespace App\Events\Estimator;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when a rate version is activated, verified or archived (and by the estimator config
 * resources on save). The integrator listens to it to bump ContentVersion and clear the API cache
 * (BACKEND-PLAN 12.3).
 */
final class EstimatorConfigChanged
{
    use Dispatchable;

    public function __construct(public readonly string $reason, public readonly ?int $rateVersionId = null) {}
}
