<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\HardeningServiceProvider;
use App\Providers\LeadsEstimatorServiceProvider;
use App\Providers\SeoServiceProvider;
use App\Providers\StaticSiteServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    LeadsEstimatorServiceProvider::class,
    SeoServiceProvider::class,
    HardeningServiceProvider::class,
    StaticSiteServiceProvider::class, // Track J (Phase 2): static export, ss-hydrate keys, lead retention.
];
