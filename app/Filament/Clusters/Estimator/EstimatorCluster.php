<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Estimator;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;

/** Estimator configuration (BACKEND-PLAN 7): packages, tiers, plot data, add-ons, rates, materials, test calculator. */
class EstimatorCluster extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'Estimator';

    protected static ?int $navigationSort = 40;

    protected static ?string $clusterBreadcrumb = 'Estimator';
}
