<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Settings;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;

/** Settings (BACKEND-PLAN 9): one Filament settings page per spatie settings class. */
class SettingsCluster extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?int $navigationSort = 80;

    protected static ?string $clusterBreadcrumb = 'Settings';
}
